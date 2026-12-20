<?php

namespace Tests\Feature\Certificates;

use App\Enums\CertificateEligibilityStatus;
use App\Enums\CertificateNumberResetPolicy;
use App\Enums\CertificateReplacementStatus;
use App\Enums\CertificateStatus;
use App\Enums\CertificationDecisionApprovalStatus;
use App\Enums\CertificationDecisionStatus;
use App\Enums\DecisionStatus;
use App\Enums\MitraStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TukStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Certificates\DTO\CertificateEligibilityResult;
use App\Modules\Certificates\Services\CertificateEligibilityService;
use App\Modules\Certificates\Services\CertificateIssuanceService;
use App\Modules\Certificates\Services\CertificateNumberGenerator;
use App\Modules\Certificates\Services\CertificatePdfService;
use App\Modules\Certificates\Services\CertificateSettingService;
use App\Modules\Certificates\Services\CertificateStatusService;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Models\CertificateHistory;
use App\Modules\Certification\Models\CertificateNumberSequence;
use App\Modules\Certification\Models\CertificateReplacement;
use App\Modules\Certification\Models\CertificateTemplate;
use App\Modules\Certification\Models\CertificateVerification;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\CertificationDecisions\Models\CertificationDecisionApproval;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Registration\Models\Registration;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\SchemeManagement\Models\SchemeVersion;
use App\Modules\TUKManagement\Models\Tuk;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\TestCase;

class CertificateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
        Storage::fake('local');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_eligibility_passes_all_twelve_checks_for_a_fully_authorized_current_competent_decision(): void
    {
        $ctx = $this->context();

        $result = app(CertificateEligibilityService::class)->evaluate($ctx['registration']);

        $this->assertTrue($result->eligible);
        $this->assertSame(12, $result->passed);
        $this->assertSame(12, $result->total);
        $this->assertCount(12, $result->checks);
        $this->assertSame([], $result->reasons);

        $this->assertSame([
            'final_competent_current_decision',
            'decision_authorized',
            'registration_verified',
            'applicant_profile_complete',
            'scheme_data_complete',
            'decision_registration_consistent',
            'no_active_certificate',
            'active_template_available',
            'validity_configuration',
            'numbering_configuration',
            'organization_identity',
            'pdf_qr_runtime',
        ], array_column($result->checks, 'key'));

        foreach ($result->checks as $check) {
            $this->assertSame(CertificateEligibilityStatus::Valid, $check['status'], $check['key']);
        }
    }

    public function test_eligibility_fails_without_a_current_final_competent_decision(): void
    {
        $ctx = $this->context(['with_decision' => false]);

        $result = app(CertificateEligibilityService::class)->evaluate($ctx['registration']);

        $this->assertFalse($result->eligible);
        $this->assertSame('invalid', $this->checkStatus($result, 'final_competent_current_decision'));
        $this->assertContains(
            'Belum ada keputusan sertifikasi final berstatus Kompeten yang aktif untuk pendaftaran ini.',
            $result->reasons
        );

        // Keputusan yang masih draft/pending tidak memenuhi syarat penerbitan.
        $draft = CertificationDecision::create([
            'registration_id' => $ctx['registration']->id,
            'applicant_id' => $ctx['registration']->applicant_id,
            'scheme_id' => $ctx['registration']->scheme_id,
            'scheme_version_id' => $ctx['registration']->scheme_version_id,
            'mitra_id' => $ctx['registration']->mitra_id,
            'tuk_id' => $ctx['registration']->tuk_id,
            'status' => DecisionStatus::Pending,
            'decision_status' => CertificationDecisionStatus::Draft,
            'is_current' => true,
        ]);

        $this->assertTrue($draft->exists);
        $again = app(CertificateEligibilityService::class)->evaluate($ctx['registration']->refresh());
        $this->assertFalse($again->eligible);
        $this->assertSame('invalid', $this->checkStatus($again, 'final_competent_current_decision'));
    }

    public function test_eligibility_requires_authorized_active_decider_and_second_approval_when_configured(): void
    {
        $ctx = $this->context(['with_decision' => false]);
        $inactiveDecider = User::factory()->withRole(UserRole::Direktur)->create(['is_active' => false]);
        $this->makeDecision($ctx['registration'], $inactiveDecider);

        $inactiveResult = app(CertificateEligibilityService::class)->evaluate($ctx['registration']);

        $this->assertFalse($inactiveResult->eligible);
        $this->assertSame('invalid', $this->checkStatus($inactiveResult, 'decision_authorized'));

        // Keputusan yang diambil oleh pengguna tanpa peran pengambil keputusan ditolak.
        $ctx2 = $this->context(['with_decision' => false]);
        $notDecider = User::factory()->withRole(UserRole::AdminLsp)->create();
        $this->makeDecision($ctx2['registration'], $notDecider);

        $roleResult = app(CertificateEligibilityService::class)->evaluate($ctx2['registration']);
        $this->assertFalse($roleResult->eligible);
        $this->assertSame('invalid', $this->checkStatus($roleResult, 'decision_authorized'));

        // Bila kebijakan mewajibkan persetujuan kedua, belum adanya approval menolak penerbitan.
        config(['sim_serti.certification_decision_require_second_approval' => true]);
        $ctx3 = $this->context(['with_decision' => false]);
        $decision = $this->makeDecision($ctx3['registration'], $ctx3['director'], [], false);

        $unapproved = app(CertificateEligibilityService::class)->evaluate($ctx3['registration']);
        $this->assertFalse($unapproved->eligible);
        $this->assertSame('invalid', $this->checkStatus($unapproved, 'decision_authorized'));

        CertificationDecisionApproval::create([
            'certification_decision_id' => $decision->id,
            'approver_id' => $ctx3['director']->id,
            'approval_level' => 1,
            'approval_status' => CertificationDecisionApprovalStatus::Approved,
            'approved_at' => now(),
        ]);

        $approved = app(CertificateEligibilityService::class)->evaluate($ctx3['registration']);
        $this->assertTrue($approved->eligible, implode(' | ', $approved->reasons));
    }

    public function test_eligibility_requires_verified_registration_and_complete_applicant_profile(): void
    {
        $ctx = $this->context(['with_decision' => false]);
        $ctx['registration']->forceFill([
            'status' => RegistrationStatus::Submitted,
            'verified_at' => null,
        ])->save();
        $this->makeDecision($ctx['registration'], $ctx['director']);

        $unverified = app(CertificateEligibilityService::class)->evaluate($ctx['registration']->refresh());
        $this->assertFalse($unverified->eligible);
        $this->assertSame('incomplete', $this->checkStatus($unverified, 'registration_verified'));

        // Profil tanpa nomor telepon dianggap belum lengkap (pemeriksaan 4).
        $ctx2 = $this->context();
        Applicant::query()->whereKey($ctx2['applicant']->id)->update(['phone' => null]);

        $incomplete = app(CertificateEligibilityService::class)->evaluate(
            Registration::query()->with(['applicant', 'scheme', 'schemeVersion'])->findOrFail($ctx2['registration']->id)
        );
        $this->assertFalse($incomplete->eligible);
        $this->assertSame('incomplete', $this->checkStatus($incomplete, 'applicant_profile_complete'));
        $this->assertStringContainsString('Nomor telepon', implode(' ', $incomplete->reasons));
    }

    public function test_eligibility_requires_current_scheme_version_and_consistent_single_current_decision(): void
    {
        $ctx = $this->context();
        $ctx['schemeVersion']->forceFill(['is_current' => false])->save();

        $staleVersion = app(CertificateEligibilityService::class)->evaluate($ctx['registration']->refresh());
        $this->assertFalse($staleVersion->eligible);
        $this->assertSame('incomplete', $this->checkStatus($staleVersion, 'scheme_data_complete'));

        $ctx2 = $this->context();
        $otherScheme = Scheme::factory()->create();
        $ctx2['decision']->forceFill(['scheme_id' => $otherScheme->id])->saveQuietly();

        $mismatch = app(CertificateEligibilityService::class)->evaluate($ctx2['registration']->refresh());
        $this->assertFalse($mismatch->eligible);
        $this->assertSame('invalid', $this->checkStatus($mismatch, 'decision_registration_consistent'));

        $ctx3 = $this->context();
        $otherApplicant = Applicant::factory()->create();
        $ctx3['decision']->forceFill(['applicant_id' => $otherApplicant->id])->saveQuietly();
        $inconsistent = app(CertificateEligibilityService::class)->evaluate($ctx3['registration']->refresh());
        $this->assertFalse($inconsistent->eligible);
        $this->assertSame('invalid', $this->checkStatus($inconsistent, 'decision_registration_consistent'));
    }

    public function test_eligibility_blocks_a_second_active_certificate_for_the_same_decision(): void
    {
        $ctx = $this->context();
        $first = $this->issueCertificate($ctx['admin'], $ctx);

        $result = app(CertificateEligibilityService::class)->evaluate($ctx['registration']->refresh());

        $this->assertSame(CertificateStatus::Issued, $first->status);
        $this->assertFalse($result->eligible);
        $this->assertSame('invalid', $this->checkStatus($result, 'no_active_certificate'));
        $this->assertStringContainsString('sudah memiliki sertifikat', implode(' ', $result->reasons));
    }

    public function test_eligibility_requires_an_active_template(): void
    {
        $ctx = $this->context();
        $inactive = CertificateTemplate::create([
            'code' => 'OLD-TEMPLATE',
            'name' => 'Template Lama',
            'version' => '1.0',
            'is_active' => false,
            'is_default' => false,
            'paper_size' => 'A4',
            'orientation' => 'portrait',
            'label' => 'DOKUMEN LAMA',
        ]);

        $result = app(CertificateEligibilityService::class)->evaluate($ctx['registration'], $inactive->id);

        $this->assertFalse($result->eligible);
        $this->assertSame('incomplete', $this->checkStatus($result, 'active_template_available'));

        // Tanpa template aktif sama sekali, penerbitan juga tidak mungkin.
        CertificateTemplate::query()->update(['is_active' => false]);
        $none = app(CertificateEligibilityService::class)->evaluate($ctx['registration']->refresh());
        $this->assertFalse($none->eligible);
        $this->assertSame('incomplete', $this->checkStatus($none, 'active_template_available'));
    }

    public function test_eligibility_rejects_invalid_validity_numbering_and_organization_configuration(): void
    {
        $ctx = $this->context();
        $setting = app(CertificateSettingService::class)->current();
        $setting->forceFill([
            'organization_name' => '',
            'organization_code' => 'bad code',
            'default_validity_years' => 0,
            'number_format' => 'TANPA-SEQUENCE',
            'number_sequence_length' => 2,
        ])->save();

        $result = app(CertificateEligibilityService::class)->evaluate($ctx['registration']);

        $this->assertFalse($result->eligible);
        $this->assertSame('invalid', $this->checkStatus($result, 'validity_configuration'));
        $this->assertSame('invalid', $this->checkStatus($result, 'numbering_configuration'));
        $this->assertSame('invalid', $this->checkStatus($result, 'organization_identity'));
        $this->assertStringContainsString('{sequence}', implode(' ', $result->reasons));
    }

    public function test_admin_can_issue_certificate_with_number_snapshot_qr_pdf_and_audit_trail(): void
    {
        $ctx = $this->context();
        $today = now('Asia/Jakarta');

        $this->actingAs($ctx['admin'])
            ->get(route('certificates.eligibility', ['registration_id' => $ctx['registration']->id]))
            ->assertOk();

        $response = $this->actingAs($ctx['admin'])->post(route('certificates.issue'), [
            'registration_id' => $ctx['registration']->id,
            'reason' => 'Penerbitan sertifikat uji.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $certificate = Certificate::query()->sole();
        $expectedNumber = sprintf(
            'KOMSINDO/%s/%s/%06d',
            strtoupper((string) preg_replace('/[^A-Za-z0-9_-]/', '', (string) $ctx['scheme']->code)),
            $today->format('Y'),
            1
        );

        $this->assertSame($expectedNumber, $certificate->certificate_number);
        $this->assertSame(CertificateStatus::Issued, $certificate->status);
        $this->assertSame($ctx['registration']->id, $certificate->registration_id);
        $this->assertSame($ctx['decision']->id, $certificate->certification_decision_id);
        $this->assertSame($ctx['applicant']->id, $certificate->applicant_id);
        $this->assertSame($ctx['admin']->id, $certificate->issued_by);
        $this->assertTrue($certificate->valid_from->isSameDay($today));
        $this->assertTrue($certificate->valid_until->isSameDay($today->copy()->addYears(3)));
        $this->assertSame(48, strlen((string) $certificate->verification_token));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{48}$/', (string) $certificate->verification_token);
        $this->assertSame(url('/verify/'.$certificate->verification_token), $certificate->verification_url);
        $this->assertSame('1.0', $certificate->template_version);
        $this->assertSame($ctx['template']->id, $certificate->certificate_template_id);

        $this->assertIsArray($certificate->snapshot);
        $this->assertSame('LSP Komsindo', $certificate->snapshot['organization']['name']);
        $this->assertSame($ctx['applicant']->name, $certificate->snapshot['holder']['name']);
        $this->assertSame($ctx['applicant']->nik, $certificate->snapshot['holder']['nik']);
        $this->assertSame($ctx['scheme']->name, $certificate->snapshot['scheme']['name']);
        $this->assertSame($expectedNumber, $certificate->snapshot['certificate']['number']);
        $this->assertSame($certificate->verification_url, $certificate->snapshot['certificate']['verification_url']);
        $this->assertSame('DRAFT TEMPLATE', $certificate->snapshot['template']['label']);

        $this->assertNotNull($certificate->qr_code_path);
        Storage::disk('local')->assertExists($certificate->qr_code_path);
        $qrSvg = Storage::disk('local')->get($certificate->qr_code_path);
        $this->assertStringContainsString('<svg', $qrSvg);

        $this->assertNotNull($certificate->file_path);
        $this->assertNotNull($certificate->pdf_hash);
        $this->assertNotNull($certificate->pdf_generated_at);
        Storage::disk('local')->assertExists($certificate->file_path);
        $pdfBytes = Storage::disk('local')->get($certificate->file_path);
        $this->assertStringStartsWith('%PDF-', $pdfBytes);
        $this->assertSame(hash('sha256', $pdfBytes), $certificate->pdf_hash);

        $this->assertDatabaseHas('certificate_histories', [
            'certificate_id' => $certificate->id,
            'action' => 'issued',
            'to_status' => CertificateStatus::Issued->value,
            'actor_id' => $ctx['admin']->id,
        ]);
        $this->assertDatabaseHas('certificate_histories', [
            'certificate_id' => $certificate->id,
            'action' => 'pdf_generated',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'certificate.issued',
            'entity_type' => $certificate->getMorphClass(),
            'entity_id' => $certificate->id,
            'user_id' => $ctx['admin']->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'certificate.number_generated',
            'user_id' => $ctx['admin']->id,
        ]);
        $this->assertSame(1, CertificateNumberSequence::query()->count());
        $this->assertSame(1, (int) CertificateNumberSequence::query()->value('sequence'));

        $this->actingAs($ctx['admin'])
            ->get(route('certificates.show', $certificate))
            ->assertOk()
            ->assertSee($certificate->certificate_number)
            ->assertSee($ctx['applicant']->name);
    }

    public function test_issuance_is_rejected_when_eligibility_fails(): void
    {
        $ctx = $this->context(['with_decision' => false]);

        $response = $this->actingAs($ctx['admin'])->post(route('certificates.issue'), [
            'registration_id' => $ctx['registration']->id,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('eligibility');
        $this->assertSame(0, Certificate::query()->count());
        $this->assertSame(0, CertificateNumberSequence::query()->count());

        $this->expectException(ValidationException::class);
        app(CertificateIssuanceService::class)->issue(
            $ctx['registration'],
            $ctx['admin'],
            Request::create('/certificates/issue', 'POST')
        );
    }

    public function test_numbering_increments_is_unique_and_resets_by_policy_and_period(): void
    {
        $ctx = $this->context();
        $generator = app(CertificateNumberGenerator::class);
        $setting = app(CertificateSettingService::class)->current();
        $request = Request::create('/certificates/issue', 'POST');

        Carbon::setTestNow(Carbon::parse('2026-12-19 10:00:00', 'Asia/Jakarta'));

        $first = $generator->generate($setting, 'SKM-UJI', $ctx['admin'], $request);
        $second = $generator->generate($setting, 'SKM-UJI', $ctx['admin'], $request);

        $this->assertSame('KOMSINDO/SKM-UJI/2026/000001', $first['certificate_number']);
        $this->assertSame('KOMSINDO/SKM-UJI/2026/000002', $second['certificate_number']);
        $this->assertSame(1, $first['sequence']);
        $this->assertSame(2, $second['sequence']);
        $this->assertSame('2026', $first['period']);
        $this->assertSame('KOMSINDO|SKM-UJI|2026', $first['scope_key']);

        // Tahun berikutnya memulai urutan baru untuk kebijakan yearly.
        Carbon::setTestNow(Carbon::parse('2027-01-02 08:00:00', 'Asia/Jakarta'));
        $nextYear = $generator->generate($setting->refresh(), 'SKM-UJI', $ctx['admin'], $request);
        $this->assertSame('KOMSINDO/SKM-UJI/2027/000001', $nextYear['certificate_number']);
        $this->assertSame('2027', $nextYear['period']);
        $this->assertSame(1, $nextYear['sequence']);

        // Kebijakan bulanan memisahkan urutan per bulan.
        $setting->forceFill(['number_reset_policy' => CertificateNumberResetPolicy::Monthly])->save();
        $janFirst = $generator->generate($setting->refresh(), 'SKM-UJI', $ctx['admin'], $request);
        $janSecond = $generator->generate($setting->refresh(), 'SKM-UJI', $ctx['admin'], $request);
        $this->assertSame('KOMSINDO/SKM-UJI/2027/000001', $janFirst['certificate_number']);
        $this->assertSame('KOMSINDO/SKM-UJI/2027/000002', $janSecond['certificate_number']);
        $this->assertSame('2027-01', $janFirst['period']);
        $this->assertSame('KOMSINDO|SKM-UJI|2027-01', $janFirst['scope_key']);

        Carbon::setTestNow(Carbon::parse('2027-02-01 08:00:00', 'Asia/Jakarta'));
        $feb = $generator->generate($setting->refresh(), 'SKM-UJI', $ctx['admin'], $request);
        $this->assertSame('KOMSINDO/SKM-UJI/2027/000001', $feb['certificate_number']);
        $this->assertSame('2027-02', $feb['period']);

        $this->assertSame(6, AuditLog::query()->where('action', 'certificate.number_generated')->count());
        $latest = AuditLog::query()->where('action', 'certificate.number_generated')->orderByDesc('id')->firstOrFail();
        $this->assertSame('2027-02', $latest->new_values['period']);
        $this->assertSame(1, $latest->new_values['sequence']);
    }

    public function test_superadmin_can_configure_and_reset_numbering_while_admin_lsp_is_forbidden(): void
    {
        $ctx = $this->context();
        $superadmin = User::factory()->withRole(UserRole::Superadmin)->create();

        $this->actingAs($superadmin)->get(route('certificates.numbering.edit'))->assertOk();

        $this->actingAs($superadmin)->put(route('certificates.numbering.update'), [
            'organization_code' => 'LSPX',
            'number_format' => 'LSPX/{scheme}/{month}/{sequence}',
            'number_sequence_length' => 4,
            'number_reset_policy' => 'monthly',
        ])->assertRedirect(route('certificates.numbering.edit'))->assertSessionHas('success');

        $setting = app(CertificateSettingService::class)->current();
        $this->assertSame('LSPX', $setting->organization_code);
        $this->assertSame('LSPX/{scheme}/{month}/{sequence}', $setting->number_format);
        $this->assertSame(4, $setting->number_sequence_length);
        $this->assertSame(CertificateNumberResetPolicy::Monthly, $setting->number_reset_policy);
        $this->assertDatabaseHas('audit_logs', ['action' => 'certificate.numbering.updated', 'user_id' => $superadmin->id]);

        $generated = app(CertificateNumberGenerator::class)->generate(
            $setting->refresh(),
            'SKM-A',
            $superadmin,
            Request::create('/certificates/issue', 'POST')
        );
        $this->assertSame('LSPX/SKM-A/'.now('Asia/Jakarta')->format('m').'/0001', $generated['certificate_number']);

        $this->actingAs($superadmin)
            ->post(route('certificates.numbering.reset'))
            ->assertRedirect(route('certificates.numbering.edit'))
            ->assertSessionHas('success');
        $this->assertSame(0, CertificateNumberSequence::query()->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'certificate.numbering.reset', 'user_id' => $superadmin->id]);

        $afterReset = app(CertificateNumberGenerator::class)->generate(
            $setting->refresh(),
            'SKM-A',
            $superadmin,
            Request::create('/certificates/issue', 'POST')
        );
        $this->assertSame('LSPX/SKM-A/'.now('Asia/Jakarta')->format('m').'/0001', $afterReset['certificate_number']);

        // Format tanpa token {sequence} ditolak oleh layanan, bukan disimpan diam-diam.
        $this->actingAs($superadmin)->put(route('certificates.numbering.update'), [
            'organization_code' => 'LSPX',
            'number_format' => 'LSPX/{scheme}/{year}',
            'number_sequence_length' => 4,
            'number_reset_policy' => 'yearly',
        ])->assertSessionHasErrors('number_format');
        $this->assertSame('LSPX/{scheme}/{month}/{sequence}', $setting->refresh()->number_format);

        // Admin LSP tidak memiliki izin pengaturan penomoran (khusus Superadmin).
        $this->actingAs($ctx['admin'])->get(route('certificates.numbering.edit'))->assertForbidden();
        $this->actingAs($ctx['admin'])->put(route('certificates.numbering.update'), [
            'organization_code' => 'HACK',
            'number_format' => 'HACK/{sequence}',
            'number_sequence_length' => 4,
            'number_reset_policy' => 'yearly',
        ])->assertForbidden();
        $this->assertSame('LSPX', $setting->refresh()->organization_code);
    }

    public function test_pdf_and_snapshot_are_immutable_and_based_on_frozen_data(): void
    {
        $ctx = $this->context();
        $certificate = $this->issueCertificate($ctx['admin'], $ctx);
        $originalPath = $certificate->file_path;
        $originalHash = $certificate->pdf_hash;
        $originalBytes = Storage::disk('local')->get($originalPath);
        $originalSnapshot = $certificate->snapshot;

        // Perubahan data master setelah penerbitan tidak boleh mengubah snapshot/PDF.
        Applicant::query()->whereKey($ctx['applicant']->id)->update(['name' => 'Nama Master Diubah']);
        Scheme::query()->whereKey($ctx['scheme']->id)->update(['name' => 'Skema Master Diubah']);
        CertificateTemplate::query()->whereKey($ctx['template']->id)->update(['label' => 'LABEL DIUBAH']);
        $certificate->refresh();

        $this->assertSame($originalSnapshot, $certificate->snapshot);
        $this->assertSame($originalHash, $certificate->pdf_hash);
        $this->assertSame($originalPath, $certificate->file_path);

        $download = $this->actingAs($ctx['admin'])->get(route('certificates.download', $certificate));
        $download->assertOk();
        $download->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('attachment;', (string) $download->headers->get('Content-Disposition'));
        $this->assertSame($originalHash, hash('sha256', $download->getContent()));

        $this->actingAs($ctx['admin'])
            ->get(route('certificates.print', $certificate))
            ->assertOk()
            ->assertSee($originalSnapshot['holder']['name'])
            ->assertSee('DRAFT TEMPLATE')
            ->assertDontSee('Nama Master Diubah')
            ->assertDontSee('Skema Master Diubah');

        // Generate ulang tidak membentuk PDF baru.
        $regenerated = app(CertificatePdfService::class)
            ->generate($certificate->refresh(), $ctx['admin'], Request::create('/certificates/download', 'GET'));
        $this->assertSame($originalPath, $regenerated->file_path);
        $this->assertSame($originalHash, $regenerated->pdf_hash);
        $this->assertSame(1, CertificateHistory::query()
            ->where('certificate_id', $certificate->id)
            ->where('action', 'pdf_generated')
            ->count());

        try {
            $certificate->forceFill(['snapshot' => array_merge($originalSnapshot, ['version' => '9.9'])])->save();
            $this->fail('Snapshot seharusnya tidak dapat diubah.');
        } catch (LogicException $e) {
            $this->assertStringContainsString('Snapshot', $e->getMessage());
        }

        try {
            $certificate->refresh()->forceFill(['pdf_hash' => str_repeat('a', 64)])->save();
            $this->fail('Hash PDF seharusnya tidak dapat diubah.');
        } catch (LogicException $e) {
            $this->assertStringContainsString('PDF', $e->getMessage());
        }

        try {
            $certificate->refresh()->forceFill(['file_path' => 'certificates/pdf/other.pdf'])->save();
            $this->fail('Path PDF seharusnya tidak dapat diubah.');
        } catch (LogicException $e) {
            $this->assertStringContainsString('PDF', $e->getMessage());
        }

        $this->assertSame($originalBytes, Storage::disk('local')->get($originalPath));
    }

    public function test_tampered_or_missing_pdf_is_never_silently_regenerated(): void
    {
        $ctx = $this->context();
        $certificate = $this->issueCertificate($ctx['admin'], $ctx);
        $path = (string) $certificate->file_path;
        $hash = (string) $certificate->pdf_hash;

        Storage::disk('local')->put($path, '%PDF-1.4 TAMPERED');

        $this->actingAs($ctx['admin'])
            ->get(route('certificates.download', $certificate))
            ->assertStatus(409);

        Storage::disk('local')->delete($path);

        $this->actingAs($ctx['admin'])
            ->get(route('certificates.download', $certificate))
            ->assertNotFound();

        $certificate->refresh();
        $this->assertSame($hash, $certificate->pdf_hash);
        $this->assertSame($path, $certificate->file_path);
        $this->assertSame(1, CertificateHistory::query()
            ->where('certificate_id', $certificate->id)
            ->where('action', 'pdf_generated')
            ->count());
    }

    public function test_public_verification_displays_minimal_data_and_logs_only_hashes(): void
    {
        $ctx = $this->context();
        $certificate = $this->issueCertificate($ctx['admin'], $ctx);
        $token = (string) $certificate->verification_token;
        $masked = $this->maskName((string) $ctx['applicant']->name);

        $response = $this->get(route('verify.show', ['token' => $token]));
        $response->assertOk();
        $response->assertSee($certificate->certificate_number);
        $response->assertSee($masked);
        $response->assertSee($ctx['scheme']->name);
        $response->assertSee('Diterbitkan');
        $response->assertSee('valid');
        $response->assertSee('tidak menampilkan NIK, alamat, kontak, atau data internal lainnya.');

        foreach ([
            (string) $ctx['applicant']->name,
            (string) $ctx['applicant']->nik,
            (string) $ctx['applicant']->email,
            (string) $ctx['applicant']->phone,
            (string) $ctx['applicant']->address,
            (string) $ctx['decision']->decision_number,
            (string) $ctx['registration']->registration_number,
            $token,
        ] as $sensitive) {
            $this->assertNotSame('', $sensitive);
            $response->assertDontSee($sensitive);
        }

        $verification = CertificateVerification::query()->sole();
        $this->assertSame($certificate->id, $verification->certificate_id);
        $this->assertSame(CertificateStatus::Issued, $verification->result);
        $this->assertSame(hash('sha256', $token.'|'.config('app.key')), $verification->verification_code);
        $this->assertNotSame($token, $verification->verification_code);
        $this->assertSame(64, strlen((string) $verification->ip_hash));
        $this->assertSame(64, strlen((string) $verification->user_agent_hash));

        // Verifikasi berdasarkan nomor sertifikat juga memakai data ter-minimalkan.
        $byNumber = $this->get(route('verify.index', ['number' => $certificate->certificate_number]));
        $byNumber->assertOk();
        $byNumber->assertSee($masked);
        $byNumber->assertDontSee((string) $ctx['applicant']->nik);
        $this->assertSame(2, CertificateVerification::query()->count());

        // Token tidak dikenal mengembalikan 404, nomor tak dikenal menampilkan pesan tidak ditemukan.
        $this->get(route('verify.show', ['token' => str_repeat('a', 40)]))->assertNotFound();
        $unknown = $this->get(route('verify.index', ['number' => 'TIDAK-ADA-999']));
        $unknown->assertOk();
        $unknown->assertSee('tidak ditemukan');
    }

    public function test_public_verification_is_rate_limited_per_ip(): void
    {
        config(['sim_serti.certificate_verification_rate_limit' => 2]);
        $ctx = $this->context();
        $certificate = $this->issueCertificate($ctx['admin'], $ctx);
        $url = route('verify.show', ['token' => $certificate->verification_token]);

        $this->get($url)->assertOk();
        $this->get($url)->assertOk();
        $this->get($url)->assertStatus(429);

        // Verifikasi valid yang berhasil tetap tercatat dua kali saja.
        $this->assertSame(2, CertificateVerification::query()->count());
    }

    public function test_certificate_lifecycle_activation_suspension_and_reactivation(): void
    {
        $ctx = $this->context();
        $certificate = $this->issueCertificate($ctx['admin'], $ctx);
        $admin = $ctx['admin'];

        $this->actingAs($admin)
            ->post(route('certificates.activate', $certificate))
            ->assertRedirect(route('certificates.show', $certificate))
            ->assertSessionHas('success');

        $certificate->refresh();
        $this->assertSame(CertificateStatus::Active, $certificate->status);
        $this->assertNotNull($certificate->activated_at);
        $this->assertDatabaseHas('certificate_histories', [
            'certificate_id' => $certificate->id,
            'action' => 'activated',
            'from_status' => CertificateStatus::Issued->value,
            'to_status' => CertificateStatus::Active->value,
            'actor_id' => $admin->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'certificate.activated',
            'entity_id' => $certificate->id,
            'user_id' => $admin->id,
        ]);

        // Aktivasi kedua pada status yang sama ditolak.
        $this->actingAs($admin)
            ->post(route('certificates.activate', $certificate))
            ->assertSessionHasErrors('status');

        // Alasan penangguhan minimal 10 karakter.
        $this->actingAs($admin)
            ->post(route('certificates.suspend', $certificate), ['reason' => 'pendek'])
            ->assertSessionHasErrors('reason');
        $this->assertSame(CertificateStatus::Active, $certificate->refresh()->status);

        $reason = 'Pelanggaran administratif pada proses sertifikasi.';
        $this->actingAs($admin)
            ->post(route('certificates.suspend', $certificate), ['reason' => $reason])
            ->assertRedirect(route('certificates.show', $certificate))
            ->assertSessionHas('success');

        $certificate->refresh();
        $this->assertSame(CertificateStatus::Suspended, $certificate->status);
        $this->assertSame($reason, $certificate->suspension_reason);
        $this->assertNotNull($certificate->suspended_at);
        $this->assertSame($admin->id, $certificate->suspended_by);
        $this->assertDatabaseHas('certificate_histories', [
            'certificate_id' => $certificate->id,
            'action' => 'suspended',
            'from_status' => CertificateStatus::Active->value,
            'to_status' => CertificateStatus::Suspended->value,
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'certificate.suspended', 'entity_id' => $certificate->id]);

        $this->actingAs($admin)
            ->post(route('certificates.reactivate', $certificate), ['reason' => 'Perbaikan administratif selesai.'])
            ->assertRedirect(route('certificates.show', $certificate))
            ->assertSessionHas('success');

        $certificate->refresh();
        $this->assertSame(CertificateStatus::Active, $certificate->status);
        $this->assertNull($certificate->suspension_reason);
        $this->assertNull($certificate->suspended_at);
        $this->assertNull($certificate->suspended_by);
        $this->assertDatabaseHas('certificate_histories', [
            'certificate_id' => $certificate->id,
            'action' => 'reactivated',
            'from_status' => CertificateStatus::Suspended->value,
            'to_status' => CertificateStatus::Active->value,
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'certificate.reactivated', 'entity_id' => $certificate->id]);

        // Pengaktifan kembali hanya untuk status ditangguhkan.
        $this->actingAs($admin)
            ->post(route('certificates.reactivate', $certificate))
            ->assertSessionHasErrors('status');
    }

    public function test_revocation_is_terminal_and_reflected_in_public_verification(): void
    {
        $ctx = $this->context();
        $certificate = $this->issueCertificate($ctx['admin'], $ctx);
        $admin = $ctx['admin'];

        app(CertificateStatusService::class)->activate(
            $certificate,
            $admin,
            Request::create('/certificates/'.$certificate->id.'/activate', 'POST')
        );

        $this->actingAs($admin)
            ->post(route('certificates.revoke', $certificate), ['reason' => 'singkat'])
            ->assertSessionHasErrors('reason');

        $reason = 'Pemalsukan bukti kompetensi pada asesmen.';
        $this->actingAs($admin)
            ->post(route('certificates.revoke', $certificate), ['reason' => $reason])
            ->assertRedirect(route('certificates.show', $certificate))
            ->assertSessionHas('success');

        $certificate->refresh();
        $this->assertSame(CertificateStatus::Revoked, $certificate->status);
        $this->assertNotNull($certificate->revoked_at);
        $this->assertSame($admin->id, $certificate->revoked_by);
        $this->assertSame($reason, $certificate->revocation_reason);
        $this->assertDatabaseHas('certificate_histories', [
            'certificate_id' => $certificate->id,
            'action' => 'revoked',
            'from_status' => CertificateStatus::Active->value,
            'to_status' => CertificateStatus::Revoked->value,
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'certificate.revoked', 'entity_id' => $certificate->id]);

        $this->actingAs($admin)
            ->post(route('certificates.revoke', $certificate), ['reason' => 'Alasan pencabutan ulang yang cukup panjang.'])
            ->assertSessionHasErrors('status');
        $this->actingAs($admin)
            ->post(route('certificates.suspend', $certificate), ['reason' => 'Alasan penangguhan setelah dicabut.'])
            ->assertSessionHasErrors('status');
        $this->actingAs($admin)
            ->post(route('certificates.replacements.store', $certificate), ['reason' => 'Permintaan penggantian setelah dicabut.'])
            ->assertSessionHasErrors('status');
        $this->assertSame(0, CertificateReplacement::query()->count());

        $public = $this->get(route('verify.show', ['token' => $certificate->verification_token]));
        $public->assertOk();
        $public->assertSee('Dicabut');
        $public->assertSee('tidak valid');
    }

    public function test_expiry_service_and_command_mark_only_due_certificates_expired(): void
    {
        $today = now('Asia/Jakarta');
        $past = $today->copy()->subDay()->toDateString();
        $future = $today->copy()->addYear()->toDateString();

        $issued = Certificate::factory()->create(['status' => CertificateStatus::Issued, 'valid_until' => $past]);
        $active = Certificate::factory()->create(['status' => CertificateStatus::Active, 'valid_until' => $past]);
        $notDue = Certificate::factory()->create(['status' => CertificateStatus::Active, 'valid_until' => $future]);
        $revoked = Certificate::factory()->create([
            'status' => CertificateStatus::Revoked,
            'valid_until' => $past,
            'revoked_at' => now(),
            'revocation_reason' => 'Sudah dicabut sebelumnya.',
        ]);

        $count = app(CertificateStatusService::class)->expireDue();

        $this->assertSame(2, $count);
        $this->assertSame(CertificateStatus::Expired, $issued->refresh()->status);
        $this->assertNotNull($issued->expired_at);
        $this->assertSame(CertificateStatus::Expired, $active->refresh()->status);
        $this->assertNotNull($active->expired_at);
        $this->assertSame(CertificateStatus::Active, $notDue->refresh()->status);
        $this->assertSame(CertificateStatus::Revoked, $revoked->refresh()->status);

        $this->assertDatabaseHas('certificate_histories', [
            'certificate_id' => $issued->id,
            'action' => 'expired',
            'from_status' => CertificateStatus::Issued->value,
            'to_status' => CertificateStatus::Expired->value,
        ]);
        $this->assertDatabaseHas('certificate_histories', [
            'certificate_id' => $active->id,
            'action' => 'expired',
            'from_status' => CertificateStatus::Active->value,
            'to_status' => CertificateStatus::Expired->value,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'certificate.expired',
            'entity_type' => $issued->getMorphClass(),
            'entity_id' => $issued->id,
        ]);

        // Idempoten: pemanggilan kedua tidak mengubah apa pun.
        $this->assertSame(0, app(CertificateStatusService::class)->expireDue());

        $another = Certificate::factory()->create(['status' => CertificateStatus::Issued, 'valid_until' => $past]);

        $this->artisan('certificates:expire')
            ->expectsOutputToContain('1')
            ->assertSuccessful();

        $this->assertSame(CertificateStatus::Expired, $another->refresh()->status);
        $this->assertSame(CertificateStatus::Active, $notDue->refresh()->status);
    }

    public function test_replacement_request_validation_rejection_and_retry(): void
    {
        $ctx = $this->context();
        $certificate = $this->issueCertificate($ctx['admin'], $ctx);
        $admin = $ctx['admin'];
        $reason = 'Koreksi ejaan nama pemegang sertifikat.';

        $this->actingAs($admin)
            ->post(route('certificates.replacements.store', $certificate), ['reason' => 'pendek'])
            ->assertSessionHasErrors('reason');

        $this->actingAs($admin)
            ->post(route('certificates.replacements.store', $certificate), ['reason' => $reason])
            ->assertRedirect(route('certificates.show', $certificate))
            ->assertSessionHas('success');

        $replacement = CertificateReplacement::query()->sole();
        $this->assertSame($certificate->id, $replacement->certificate_id);
        $this->assertSame($admin->id, $replacement->requested_by);
        $this->assertSame($reason, $replacement->reason);
        $this->assertSame(CertificateReplacementStatus::Pending, $replacement->status);
        $this->assertSame($ctx['decision']->id, $replacement->metadata['current_decision_id']);
        $this->assertSame(CertificateStatus::Issued, $certificate->refresh()->status);
        $this->assertDatabaseHas('certificate_histories', [
            'certificate_id' => $certificate->id,
            'action' => 'replacement_requested',
            'actor_id' => $admin->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'certificate.replacement_requested',
            'entity_id' => $certificate->id,
        ]);

        // Hanya satu permintaan pending per sertifikat.
        $this->actingAs($admin)
            ->post(route('certificates.replacements.store', $certificate), ['reason' => $reason])
            ->assertSessionHasErrors('replacement');
        $this->assertSame(1, CertificateReplacement::query()->count());

        $this->actingAs($admin)
            ->post(route('certificates.replacements.reject', [$certificate, $replacement]), ['review_notes' => 'singkat'])
            ->assertSessionHasErrors('review_notes');

        $rejectNote = 'Data pada sertifikat lama sudah benar dan tidak perlu diganti.';
        $this->actingAs($admin)
            ->post(route('certificates.replacements.reject', [$certificate, $replacement]), ['review_notes' => $rejectNote])
            ->assertRedirect(route('certificates.show', $certificate))
            ->assertSessionHas('success');

        $replacement->refresh();
        $this->assertSame(CertificateReplacementStatus::Rejected, $replacement->status);
        $this->assertSame($admin->id, $replacement->reviewed_by);
        $this->assertNotNull($replacement->reviewed_at);
        $this->assertSame($rejectNote, $replacement->review_notes);
        $this->assertSame(CertificateStatus::Issued, $certificate->refresh()->status);
        $this->assertDatabaseHas('certificate_histories', [
            'certificate_id' => $certificate->id,
            'action' => 'replacement_rejected',
            'actor_id' => $admin->id,
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'certificate.replacement_rejected']);

        $this->actingAs($admin)
            ->post(route('certificates.replacements.reject', [$certificate, $replacement]), ['review_notes' => $rejectNote])
            ->assertSessionHasErrors('status');

        // Setelah penolakan, pengajuan baru diperbolehkan.
        $this->actingAs($admin)
            ->post(route('certificates.replacements.store', $certificate), ['reason' => $reason])
            ->assertRedirect(route('certificates.show', $certificate))
            ->assertSessionHas('success');
        $this->assertSame(2, CertificateReplacement::query()->count());
        $this->assertSame(1, CertificateReplacement::query()->where('status', CertificateReplacementStatus::Pending->value)->count());
    }

    public function test_replacement_approval_marks_old_certificate_replaced_and_issues_new_certificate(): void
    {
        $ctx = $this->context();
        $old = $this->issueCertificate($ctx['admin'], $ctx);
        $admin = $ctx['admin'];
        $reason = 'Koreksi data pemegang sertifikat sesuai dokumen resmi.';

        $this->actingAs($admin)
            ->post(route('certificates.replacements.store', $old), ['reason' => $reason])
            ->assertSessionHas('success');
        $replacement = CertificateReplacement::query()->sole();

        $notes = 'Disetujui setelah verifikasi dokumen pendukung.';
        $response = $this->actingAs($admin)
            ->post(route('certificates.replacements.approve', [$old, $replacement]), ['review_notes' => $notes]);

        $response->assertRedirect(route('certificates.show', $old));
        $response->assertSessionHas('success');

        $old->refresh();
        $replacement->refresh();
        $new = Certificate::query()->whereKey($replacement->replacement_certificate_id)->firstOrFail();

        $this->assertSame(CertificateStatus::Replaced, $old->status);
        $this->assertNotNull($old->replaced_at);
        $this->assertTrue((bool) ($old->metadata['is_superseded'] ?? false));
        $this->assertSame($new->id, $old->metadata['replacement_certificate_id'] ?? null);
        $this->assertSame($new->certificate_number, $old->metadata['replaced_by'] ?? null);

        $this->assertSame(CertificateStatus::Issued, $new->status);
        $this->assertNotSame($old->id, $new->id);
        $this->assertSame($old->id, $new->replacement_of_certificate_id);
        $this->assertSame($old->certification_decision_id, $new->certification_decision_id);
        $this->assertNotSame($old->certificate_number, $new->certificate_number);
        $this->assertStringEndsWith('/000002', $new->certificate_number);
        $this->assertNotSame($old->verification_token, $new->verification_token);
        $this->assertNotSame($old->pdf_hash, $new->pdf_hash);
        $this->assertNotSame($old->file_path, $new->file_path);
        Storage::disk('local')->assertExists((string) $new->file_path);
        Storage::disk('local')->assertExists((string) $new->qr_code_path);
        $this->assertSame($old->id, $new->snapshot['issuance']['replacement_of_certificate_id'] ?? null);
        $this->assertSame($old->certificate_number, $new->snapshot['issuance']['replacement_of_number'] ?? null);
        $this->assertSame($reason, $new->metadata['replacement_reason'] ?? null);

        $this->assertSame(CertificateReplacementStatus::Completed, $replacement->status);
        $this->assertSame($new->id, $replacement->replacement_certificate_id);
        $this->assertSame($admin->id, $replacement->reviewed_by);
        $this->assertNotNull($replacement->reviewed_at);
        $this->assertNotNull($replacement->completed_at);
        $this->assertSame($notes, $replacement->review_notes);

        $this->assertDatabaseHas('certificate_histories', [
            'certificate_id' => $old->id,
            'action' => 'replaced',
            'from_status' => CertificateStatus::Issued->value,
            'to_status' => CertificateStatus::Replaced->value,
        ]);
        $this->assertDatabaseHas('certificate_histories', [
            'certificate_id' => $new->id,
            'action' => 'issued',
        ]);
        $this->assertDatabaseHas('certificate_histories', [
            'certificate_id' => $new->id,
            'action' => 'replacement_issued',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'certificate.replaced',
            'entity_type' => $old->getMorphClass(),
            'entity_id' => $old->id,
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'certificate.replacement_completed']);

        // Persetujuan ulang permintaan yang sudah selesai ditolak.
        $this->actingAs($admin)
            ->post(route('certificates.replacements.approve', [$old, $replacement]), ['review_notes' => $notes])
            ->assertSessionHasErrors('status');
        $this->assertSame(2, Certificate::query()->count());

        // Sertifikat lama tidak valid lagi; sertifikat pengganti valid.
        $this->get(route('verify.show', ['token' => $old->verification_token]))
            ->assertOk()
            ->assertSee('Digantikan')
            ->assertSee('tidak valid');
        $this->get(route('verify.show', ['token' => $new->verification_token]))
            ->assertOk()
            ->assertSee($new->certificate_number)
            ->assertSee('Diterbitkan');
    }

    public function test_scoping_and_idor_protection_for_roles(): void
    {
        $ctxA = $this->context();
        $ctxB = $this->context();
        $certA = $this->issueCertificate($ctxA['admin'], $ctxA);
        $certB = $this->issueCertificate($ctxB['admin'], $ctxB);

        $asesiA = User::factory()->withRole(UserRole::Asesi)->create();
        $ctxA['applicant']->forceFill(['user_id' => $asesiA->id])->save();
        $adminMitraA = User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => $ctxA['mitra']->id]);
        $adminMitraB = User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => $ctxB['mitra']->id]);
        $adminTukA = User::factory()->withRole(UserRole::AdminTuk)->create(['tuk_id' => $ctxA['tuk']->id]);
        $adminTukB = User::factory()->withRole(UserRole::AdminTuk)->create(['tuk_id' => $ctxB['tuk']->id]);
        $asesor = User::factory()->withRole(UserRole::Asesor)->create();
        $direktur = User::factory()->withRole(UserRole::Direktur)->create();

        // Asesi hanya melihat/mengunduh sertifikat miliknya sendiri.
        $this->actingAs($asesiA)->get(route('certificates.show', $certA))->assertOk();
        $this->actingAs($asesiA)->get(route('certificates.show', $certB))->assertForbidden();
        $this->actingAs($asesiA)->get(route('certificates.index'))
            ->assertOk()
            ->assertSee($certA->certificate_number)
            ->assertDontSee($certB->certificate_number);
        $this->actingAs($asesiA)->get(route('certificates.download', $certA))->assertOk();
        $this->actingAs($asesiA)->get(route('certificates.download', $certB))->assertForbidden();
        $this->actingAs($asesiA)->get(route('certificates.export'))->assertForbidden();
        $this->actingAs($asesiA)->post(route('certificates.issue'), ['registration_id' => $ctxA['registration']->id])->assertForbidden();
        $this->actingAs($asesiA)->post(route('certificates.activate', $certA))->assertForbidden();
        $this->actingAs($asesiA)->get(route('certificates.history', $certA))->assertForbidden();

        // Admin Mitra dibatasi pada mitra_id masing-masing.
        $this->actingAs($adminMitraA)->get(route('certificates.show', $certA))->assertOk();
        $this->actingAs($adminMitraA)->get(route('certificates.show', $certB))->assertForbidden();
        $this->actingAs($adminMitraA)->get(route('certificates.index'))
            ->assertOk()
            ->assertSee($certA->certificate_number)
            ->assertDontSee($certB->certificate_number);
        $this->actingAs($adminMitraB)->get(route('certificates.show', $certA))->assertForbidden();
        $this->actingAs($adminMitraA)->post(route('certificates.revoke', $certA), ['reason' => 'Alasan pencabutan oleh mitra.'])->assertForbidden();

        // Admin TUK dibatasi pada tuk_id masing-masing.
        $this->actingAs($adminTukA)->get(route('certificates.show', $certA))->assertOk();
        $this->actingAs($adminTukA)->get(route('certificates.show', $certB))->assertForbidden();
        $this->actingAs($adminTukA)->get(route('certificates.index'))
            ->assertOk()
            ->assertSee($certA->certificate_number)
            ->assertDontSee($certB->certificate_number);
        $this->actingAs($adminTukB)->get(route('certificates.show', $certA))->assertForbidden();

        // Direktur melihat semua tetapi tidak dapat mengubah siklus hidup/pengaturan.
        $this->actingAs($direktur)->get(route('certificates.index'))
            ->assertOk()
            ->assertSee($certA->certificate_number)
            ->assertSee($certB->certificate_number);
        $this->actingAs($direktur)->get(route('certificates.show', $certA))->assertOk();
        $this->actingAs($direktur)->post(route('certificates.revoke', $certA), ['reason' => 'Alasan pencabutan oleh direktur.'])->assertForbidden();
        $this->actingAs($direktur)->get(route('certificates.settings.edit'))->assertForbidden();
        $this->actingAs($direktur)->get(route('certificates.templates.index'))->assertForbidden();

        // Asesor tanpa izin/skope sertifikat tidak memperoleh akses data apa pun.
        $this->actingAs($asesor)->get(route('certificates.index'))->assertForbidden();
        $this->actingAs($asesor)->get(route('certificates.show', $certA))->assertForbidden();

        // Tamu diarahkan ke login untuk area pengelolaan.
        auth()->logout();
        $this->get(route('certificates.index'))->assertRedirect(route('login'));
    }

    public function test_cross_certificate_replacement_and_privileged_endpoints_are_protected(): void
    {
        $ctx = $this->context();
        $certA = $this->issueCertificate($ctx['admin'], $ctx);
        $ctxB = $this->context();
        $certB = $this->issueCertificate($ctxB['admin'], $ctxB);

        $this->actingAs($ctx['admin'])
            ->post(route('certificates.replacements.store', $certA), ['reason' => 'Koreksi data sertifikat pertama.'])
            ->assertSessionHas('success');
        $replacement = CertificateReplacement::query()->sole();

        // Replacement milik sertifikat A tidak boleh diproses melalui URL sertifikat B.
        $this->actingAs($ctx['admin'])
            ->post(route('certificates.replacements.approve', [$certB, $replacement]), ['review_notes' => 'Mencoba lintas sertifikat.'])
            ->assertNotFound();
        $this->actingAs($ctx['admin'])
            ->post(route('certificates.replacements.reject', [$certB, $replacement]), ['review_notes' => 'Mencoba lintas sertifikat.'])
            ->assertNotFound();
        $this->assertSame(CertificateReplacementStatus::Pending, $replacement->refresh()->status);
        $this->assertSame(CertificateStatus::Issued, $certA->refresh()->status);

        // Pengaturan organisasi dan template hanya untuk peran berwenang.
        $this->actingAs($ctx['admin'])->get(route('certificates.settings.edit'))->assertForbidden();
        $this->actingAs($ctx['admin'])->put(route('certificates.settings.update'), [
            'organization_name' => 'Diubah Admin LSP',
            'default_validity_years' => 3,
        ])->assertForbidden();
        $this->actingAs($ctx['admin'])->get(route('certificates.numbering.edit'))->assertForbidden();

        $asesi = User::factory()->withRole(UserRole::Asesi)->create();
        $this->actingAs($asesi)->get(route('certificates.templates.index'))->assertForbidden();
        $this->actingAs($asesi)->get(route('certificates.eligibility'))->assertForbidden();
    }

    public function test_management_dashboard_supports_search_filter_stats_and_csv_export(): void
    {
        $ctxA = $this->context();
        $certA = $this->issueCertificate($ctxA['admin'], $ctxA);
        app(CertificateStatusService::class)->activate(
            $certA,
            $ctxA['admin'],
            Request::create('/certificates/'.$certA->id.'/activate', 'POST')
        );

        $ctxB = $this->context(['admin' => $ctxA['admin']]);
        $ctxB['applicant']->forceFill(['name' => 'Peserta Unik Pencarian'])->save();
        $certB = $this->issueCertificate($ctxA['admin'], $ctxB);

        $this->actingAs($ctxA['admin'])
            ->get(route('certificates.index'))
            ->assertOk()
            ->assertSee($certA->certificate_number)
            ->assertSee($certB->certificate_number)
            ->assertSee('Aktif')
            ->assertSee('Diterbitkan');

        $this->actingAs($ctxA['admin'])
            ->get(route('certificates.index', ['search' => 'Peserta Unik Pencarian']))
            ->assertOk()
            ->assertSee($certB->certificate_number)
            ->assertDontSee($certA->certificate_number);

        $this->actingAs($ctxA['admin'])
            ->get(route('certificates.index', ['status' => 'active']))
            ->assertOk()
            ->assertSee($certA->certificate_number)
            ->assertDontSee($certB->certificate_number);

        $this->actingAs($ctxA['admin'])
            ->get(route('certificates.index', ['scheme_id' => $ctxB['scheme']->id]))
            ->assertOk()
            ->assertSee($certB->certificate_number)
            ->assertDontSee($certA->certificate_number);

        $this->actingAs($ctxA['admin'])
            ->get(route('certificates.index', ['date_from' => now('Asia/Jakarta')->toDateString(), 'date_to' => now('Asia/Jakarta')->toDateString()]))
            ->assertOk()
            ->assertSee($certA->certificate_number)
            ->assertSee($certB->certificate_number);

        $export = $this->actingAs($ctxA['admin'])->get(route('certificates.export', ['search' => 'Peserta Unik Pencarian']));
        $export->assertOk();
        $this->assertStringContainsString('text/csv', (string) $export->headers->get('Content-Type'));
        $this->assertStringContainsString('sertifikat-', (string) $export->headers->get('Content-Disposition'));
        $csv = $export->streamedContent();
        $this->assertStringContainsString('Nomor Sertifikat', $csv);
        $this->assertStringContainsString($certB->certificate_number, $csv);
        $this->assertStringNotContainsString($certA->certificate_number, $csv);

        // Filter yang tidak valid ditolak validasi.
        $this->actingAs($ctxA['admin'])
            ->get(route('certificates.index', ['status' => 'status-palsu']))
            ->assertSessionHasErrors('status');
    }

    public function test_certificate_template_versioning_default_rules_and_file_upload(): void
    {
        $ctx = $this->context();
        $admin = $ctx['admin'];
        $default = $ctx['template'];

        $this->actingAs($admin)->get(route('certificates.templates.index'))->assertOk()->assertSee('DEFAULT');
        $this->actingAs($admin)->get(route('certificates.templates.create'))->assertOk();

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Y9Zl1sAAAAASUVORK5CYII=');
        $background = UploadedFile::fake()->createWithContent('latar.png', $png);

        $this->actingAs($admin)->post(route('certificates.templates.store'), [
            'code' => 'resmi',
            'name' => 'Template Resmi LSP',
            'description' => 'Template resmi untuk penerbitan.',
            'label' => 'DOKUMEN RESMI',
            'paper_size' => 'A4',
            'orientation' => 'landscape',
            'layout' => '{"header":"kop","footer":"ttd"}',
            'background' => $background,
            'version' => '1.0',
            'is_active' => '1',
        ])->assertRedirect(route('certificates.templates.index'))->assertSessionHas('success');

        $template = CertificateTemplate::query()->where('code', 'RESMI')->firstOrFail();
        $this->assertSame('Template Resmi LSP', $template->name);
        $this->assertSame('DOKUMEN RESMI', $template->label);
        $this->assertSame('landscape', $template->orientation);
        $this->assertSame('kop', $template->layout['header']);
        $this->assertSame('ttd', $template->layout['footer']);
        $this->assertSame('1.0', $template->version);
        $this->assertTrue($template->is_active);
        $this->assertFalse($template->is_default);
        $this->assertSame($admin->id, $template->updated_by);
        $this->assertNotNull($template->background_path);
        Storage::disk('local')->assertExists($template->background_path);
        $this->assertDatabaseHas('audit_logs', ['action' => 'certificate.template.created', 'entity_id' => $template->id]);

        $this->actingAs($admin)->get(route('certificates.templates.edit', $template))->assertOk();

        $this->actingAs($admin)->put(route('certificates.templates.update', $template), [
            'name' => 'Template Resmi LSP Revisi',
            'label' => 'DOKUMEN RESMI REVISI',
            'description' => 'Revisi isi template.',
        ])->assertRedirect(route('certificates.templates.index'))->assertSessionHas('success');

        $template->refresh();
        $this->assertSame('Template Resmi LSP Revisi', $template->name);
        $this->assertSame('DOKUMEN RESMI REVISI', $template->label);
        $this->assertSame('1.1', $template->version);
        $this->assertDatabaseHas('audit_logs', ['action' => 'certificate.template.updated', 'entity_id' => $template->id]);

        $this->actingAs($admin)
            ->post(route('certificates.templates.set-default', $template))
            ->assertRedirect(route('certificates.templates.index'))
            ->assertSessionHas('success');

        $this->assertTrue($template->refresh()->is_default);
        $this->assertFalse($default->refresh()->is_default);
        $this->assertSame($template->id, app(CertificateSettingService::class)->current()->default_template_id);
        $this->assertDatabaseHas('audit_logs', ['action' => 'certificate.template.default_set']);

        // Template default tidak boleh dinonaktifkan.
        $this->actingAs($admin)
            ->post(route('certificates.templates.deactivate', $template))
            ->assertSessionHasErrors('template');
        $this->assertTrue($template->refresh()->is_active);

        // Kembalikan default ke DEFAULT, lalu nonaktifkan template lain.
        $this->actingAs($admin)->post(route('certificates.templates.set-default', $default))->assertSessionHas('success');
        $this->assertFalse($template->refresh()->is_default);

        $this->actingAs($admin)
            ->post(route('certificates.templates.deactivate', $template))
            ->assertRedirect(route('certificates.templates.index'))
            ->assertSessionHas('success');
        $this->assertFalse($template->refresh()->is_active);
        $this->assertDatabaseHas('audit_logs', ['action' => 'certificate.template.deactivated', 'entity_id' => $template->id]);

        $this->actingAs($admin)
            ->post(route('certificates.templates.activate', $template))
            ->assertRedirect(route('certificates.templates.index'))
            ->assertSessionHas('success');
        $this->assertTrue($template->refresh()->is_active);
        $this->assertDatabaseHas('audit_logs', ['action' => 'certificate.template.activated', 'entity_id' => $template->id]);

        // Kode duplikat ditolak.
        $this->actingAs($admin)->post(route('certificates.templates.store'), [
            'code' => 'RESMI',
            'name' => 'Duplikat',
            'label' => 'DUPLIKAT',
            'paper_size' => 'A4',
            'orientation' => 'portrait',
        ])->assertSessionHasErrors('code');
    }

    public function test_superadmin_can_update_certificate_settings_and_changes_apply_to_new_issuance(): void
    {
        $ctx = $this->context();
        $superadmin = User::factory()->withRole(UserRole::Superadmin)->create();
        $default = $ctx['template'];

        $this->actingAs($superadmin)->get(route('certificates.settings.edit'))->assertOk();

        $this->actingAs($superadmin)->put(route('certificates.settings.update'), [
            'organization_name' => 'LSP Komsindo Mandiri',
            'organization_address' => 'Jl. Pendidikan No. 10, Bandung',
            'organization_contact' => '022-123456',
            'organization_website' => 'https://lsp-komsindo.test',
            'default_validity_years' => 5,
            'verification_notice' => 'Pemberitahuan verifikasi khusus.',
            'default_template_id' => $default->id,
        ])->assertRedirect(route('certificates.settings.edit'))->assertSessionHas('success');

        $setting = app(CertificateSettingService::class)->current();
        $this->assertSame('LSP Komsindo Mandiri', $setting->organization_name);
        $this->assertSame('Jl. Pendidikan No. 10, Bandung', $setting->organization_address);
        $this->assertSame(5, $setting->default_validity_years);
        $this->assertSame('Pemberitahuan verifikasi khusus.', $setting->verification_notice);
        $this->assertSame($default->id, $setting->default_template_id);
        $this->assertSame($superadmin->id, $setting->updated_by);
        $this->assertDatabaseHas('audit_logs', ['action' => 'certificate.settings.updated', 'user_id' => $superadmin->id]);

        $certificate = $this->issueCertificate($ctx['admin'], $ctx);
        $this->assertTrue($certificate->valid_until->isSameDay(now('Asia/Jakarta')->addYears(5)));
        $this->assertSame('LSP Komsindo Mandiri', $certificate->snapshot['organization']['name']);
        $this->assertSame('https://lsp-komsindo.test', $certificate->snapshot['organization']['website']);

        $this->get(route('verify.show', ['token' => $certificate->verification_token]))
            ->assertOk()
            ->assertSee('Pemberitahuan verifikasi khusus.');

        // Template default harus aktif.
        $inactive = CertificateTemplate::create([
            'code' => 'INACTIVE-TPL',
            'name' => 'Tidak Aktif',
            'version' => '1.0',
            'is_active' => false,
            'is_default' => false,
            'paper_size' => 'A4',
            'orientation' => 'portrait',
            'label' => 'TIDAK AKTIF',
        ]);

        $this->actingAs($superadmin)->put(route('certificates.settings.update'), [
            'organization_name' => 'LSP Komsindo Mandiri',
            'default_validity_years' => 5,
            'default_template_id' => $inactive->id,
        ])->assertSessionHasErrors('default_template_id');

        $this->assertSame($default->id, $setting->refresh()->default_template_id);
    }

    public function test_history_page_immutability_guards_and_legacy_certificate_creation_guard(): void
    {
        $ctx = $this->context();
        $certificate = $this->issueCertificate($ctx['admin'], $ctx);

        $this->get(route('verify.show', ['token' => $certificate->verification_token]))->assertOk();
        $verification = CertificateVerification::query()->sole();

        $direktur = User::factory()->withRole(UserRole::Direktur)->create();
        $historyPage = $this->actingAs($direktur)->get(route('certificates.history', $certificate));
        $historyPage->assertOk();
        $historyPage->assertSee('issued');
        $historyPage->assertSee('pdf_generated');
        $historyPage->assertSee($verification->verification_code);

        $adminLspHistory = $this->actingAs($ctx['admin'])->get(route('certificates.history', $certificate));
        $adminLspHistory->assertOk();

        $history = CertificateHistory::query()->where('certificate_id', $certificate->id)->firstOrFail();
        try {
            $history->forceFill(['reason' => 'Diubah'])->save();
            $this->fail('Riwayat sertifikat seharusnya immutable.');
        } catch (LogicException $e) {
            $this->assertStringContainsString('immutable', $e->getMessage());
        }

        try {
            $history->delete();
            $this->fail('Riwayat sertifikat seharusnya tidak dapat dihapus.');
        } catch (LogicException $e) {
            $this->assertStringContainsString('tidak boleh dihapus', $e->getMessage());
        }

        // Sertifikat tidak boleh dibuat dari keputusan non-kompeten.
        $registration = $ctx['registration'];
        $nonCompetent = CertificationDecision::factory()->notYetCompetent()->create([
            'registration_id' => $registration->id,
            'applicant_id' => $registration->applicant_id,
            'scheme_id' => $registration->scheme_id,
            'scheme_version_id' => $registration->scheme_version_id,
            'mitra_id' => $registration->mitra_id,
            'tuk_id' => $registration->tuk_id,
            'version_number' => 2,
            'is_current' => false,
        ]);

        $this->expectException(LogicException::class);
        Certificate::create([
            'certificate_number' => 'KOMSINDO/INVALID/2026/000099',
            'certification_decision_id' => $nonCompetent->id,
            'registration_id' => $registration->id,
            'applicant_id' => $registration->applicant_id,
            'scheme_id' => $registration->scheme_id,
            'status' => CertificateStatus::Issued,
            'issued_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    private function context(array $options = []): array
    {
        $admin = $options['admin'] ?? User::factory()->withRole(UserRole::AdminLsp)->create();
        $director = $options['director'] ?? User::factory()->withRole(UserRole::Direktur)->create();
        $mitra = $options['mitra'] ?? Mitra::factory()->create([
            'status' => MitraStatus::Active,
            'is_active' => true,
        ]);
        $tuk = $options['tuk'] ?? Tuk::factory()->create([
            'mitra_id' => $mitra->id,
            'status' => TukStatus::Active,
            'is_active' => true,
        ]);
        $scheme = $options['scheme'] ?? Scheme::factory()->create();
        $schemeVersion = SchemeVersion::create([
            'scheme_id' => $scheme->id,
            'version' => '1.0',
            'code' => 'SV-'.$scheme->id.'-1.0',
            'name' => $scheme->name,
            'is_current' => true,
            'effective_from' => now()->subMonth()->toDateString(),
        ]);
        $applicant = $options['applicant'] ?? Applicant::factory()->create();
        $registration = Registration::factory()->verified()->create([
            'applicant_id' => $applicant->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
            'scheme_id' => $scheme->id,
            'scheme_version_id' => $schemeVersion->id,
        ]);

        $decision = null;

        if ($options['with_decision'] ?? true) {
            $decision = $this->makeDecision(
                $registration,
                $director,
                $options['decision_overrides'] ?? [],
                $options['with_approval'] ?? true,
            );
        }

        $template = CertificateTemplate::query()->where('code', 'DEFAULT')->firstOrFail();

        return [
            'admin' => $admin,
            'director' => $director,
            'mitra' => $mitra,
            'tuk' => $tuk,
            'scheme' => $scheme,
            'schemeVersion' => $schemeVersion,
            'applicant' => $applicant,
            'registration' => $registration,
            'decision' => $decision,
            'template' => $template,
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeDecision(
        Registration $registration,
        User $decider,
        array $overrides = [],
        bool $withApproval = true,
    ): CertificationDecision {
        $decision = CertificationDecision::create(array_merge([
            'registration_id' => $registration->id,
            'applicant_id' => $registration->applicant_id,
            'scheme_id' => $registration->scheme_id,
            'scheme_version_id' => $registration->scheme_version_id,
            'mitra_id' => $registration->mitra_id,
            'tuk_id' => $registration->tuk_id,
            'decision_number' => 'KEP-'.now()->format('Ymd').'-'.fake()->unique()->numerify('######'),
            'status' => DecisionStatus::Competent,
            'decision_status' => CertificationDecisionStatus::Competent,
            'assigned_decider_id' => $decider->id,
            'assigned_by' => $decider->id,
            'assigned_at' => now(),
            'decided_by' => $decider->id,
            'decided_by_name' => $decider->name,
            'decided_at' => now(),
            'effective_date' => now()->toDateString(),
            'expiry_date' => now()->addYears(3)->toDateString(),
            'is_current' => true,
            'version_number' => 1,
            'created_by' => $decider->id,
        ], $overrides));

        if ($withApproval) {
            CertificationDecisionApproval::create([
                'certification_decision_id' => $decision->id,
                'approver_id' => $decider->id,
                'approval_level' => 1,
                'approval_status' => CertificationDecisionApprovalStatus::Approved,
                'approved_at' => now(),
            ]);
        }

        return $decision;
    }

    /**
     * @param  array<string, mixed>  $ctx
     * @param  array<string, mixed>  $options
     */
    private function issueCertificate(User $actor, array $ctx, array $options = []): Certificate
    {
        return app(CertificateIssuanceService::class)->issue(
            $ctx['registration'],
            $actor,
            Request::create('/certificates/issue', 'POST'),
            isset($options['template_id']) ? (int) $options['template_id'] : null,
            $options,
        );
    }

    private function checkStatus(CertificateEligibilityResult $result, string $key): string
    {
        foreach ($result->checks as $check) {
            if ($check['key'] === $key) {
                return $check['status']->value;
            }
        }

        $this->fail('Pemeriksaan kelayakan tidak ditemukan: '.$key);
    }

    private function maskName(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name)) ?: [];
        $masked = [];

        foreach ($parts as $part) {
            if ($part !== '') {
                $masked[] = mb_strtoupper(mb_substr($part, 0, 1)).'***';
            }
        }

        return implode(' ', $masked);
    }
}
