<?php

namespace Tests\Feature\Assessor;

use App\Enums\AssessorStatus;
use App\Enums\DocumentStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\Scheduling\Models\ScheduleAssessor;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Models\Assessor;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AssessorManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_guest_and_user_without_permission_cannot_access_assessor_management(): void
    {
        $this->get(route('assessors.index'))->assertRedirect(route('login'));

        $user = User::factory()->create();

        $this->actingAs($user)->get(route('assessors.index'))->assertForbidden();
        $this->actingAs($user)->get(route('assessors.create'))->assertForbidden();
    }

    public function test_admin_lsp_can_create_and_update_assessor_with_audit_trail(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);
        $mitra = Mitra::factory()->create();
        $tuk = Tuk::factory()->create(['mitra_id' => $mitra->id]);
        $account = $this->userWithRole(UserRole::Asesor);

        $this->actingAs($admin)
            ->post(route('assessors.store'), $this->assessorPayload([
                'user_id' => $account->id,
                'mitra_id' => $mitra->id,
                'tuk_id' => $tuk->id,
                'name' => 'Asesor Uji',
                'title' => 'S.Kom.',
                'registration_number' => 'asr-uji-001',
            ]))
            ->assertSessionHasNoErrors();

        $assessor = Assessor::query()->firstOrFail();
        $this->assertSame('ASR-UJI-001', $assessor->registration_number);
        $this->assertSame($account->id, $assessor->user_id);
        $this->assertSame($mitra->id, $assessor->tuk->mitra_id);
        $this->assertSame(AssessorStatus::Active, $assessor->status);
        $this->assertTrue($assessor->is_active);
        $this->assertSame('Asesor Uji, S.Kom.', $assessor->displayName());

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'assessor.created',
            'entity_id' => $assessor->id,
            'entity_type' => $assessor->getMorphClass(),
        ]);

        $this->actingAs($admin)
            ->put(route('assessors.update', $assessor), $this->assessorPayload([
                'user_id' => $account->id,
                'mitra_id' => $mitra->id,
                'tuk_id' => $tuk->id,
                'name' => 'Asesor Uji Diperbarui',
                'title' => 'M.T.',
            ]))
            ->assertRedirect(route('assessors.show', $assessor));

        $assessor->refresh();
        $this->assertSame('Asesor Uji Diperbarui', $assessor->name);
        $this->assertSame('M.T.', $assessor->title);
        $this->assertSame(AssessorStatus::Active, $assessor->status);

        $log = AuditLog::query()->where('action', 'assessor.updated')->latest('id')->firstOrFail();
        $this->assertSame('Asesor Uji', $log->old_values['name']);
        $this->assertSame('Asesor Uji Diperbarui', $log->new_values['name']);
    }

    public function test_registration_number_national_id_and_user_link_must_be_unique(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);
        $account = $this->userWithRole(UserRole::Asesor);
        $existing = Assessor::factory()->create([
            'user_id' => $account->id,
            'registration_number' => 'ASR-DUP-001',
            'national_id' => '3273010101010001',
        ]);

        $this->actingAs($admin)
            ->post(route('assessors.store'), $this->assessorPayload([
                'user_id' => $account->id,
                'registration_number' => 'ASR-DUP-001',
                'national_id' => '3273010101010001',
            ]))
            ->assertSessionHasErrors(['user_id', 'registration_number', 'national_id']);

        $this->assertSame(1, Assessor::query()->count());
        $this->assertTrue($existing->exists);
    }

    public function test_assessor_date_order_and_mitra_tuk_relation_are_validated(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);
        $mitraA = Mitra::factory()->create();
        $mitraB = Mitra::factory()->create();
        $tukB = Tuk::factory()->create(['mitra_id' => $mitraB->id]);

        $this->actingAs($admin)
            ->post(route('assessors.store'), $this->assessorPayload([
                'mitra_id' => $mitraA->id,
                'tuk_id' => $tukB->id,
                'certified_at' => '2027-01-01',
                'certificate_expires_at' => '2026-01-01',
            ]))
            ->assertSessionHasErrors('certificate_expires_at');

        $this->actingAs($admin)
            ->post(route('assessors.store'), $this->assessorPayload([
                'mitra_id' => $mitraA->id,
                'tuk_id' => $tukB->id,
                'certified_at' => '2025-01-01',
                'certificate_expires_at' => '2028-01-01',
            ]))
            ->assertSessionHasErrors('tuk_id');

        $this->assertSame(0, Assessor::query()->count());
    }

    public function test_assessor_scope_is_applied_per_role(): void
    {
        $mitraA = Mitra::factory()->create();
        $mitraB = Mitra::factory()->create();
        $tukA = Tuk::factory()->create(['mitra_id' => $mitraA->id]);
        $tukB = Tuk::factory()->create(['mitra_id' => $mitraB->id]);

        $assessorA = Assessor::factory()->create([
            'mitra_id' => $mitraA->id,
            'tuk_id' => $tukA->id,
            'name' => 'Asesor Lingkup A',
        ]);
        $assessorB = Assessor::factory()->create([
            'mitra_id' => $mitraB->id,
            'tuk_id' => $tukB->id,
            'name' => 'Asesor Lingkup B',
        ]);

        $adminTuk = $this->userWithRole(UserRole::AdminTuk, ['tuk_id' => $tukA->id, 'mitra_id' => $mitraA->id]);

        $this->actingAs($adminTuk)
            ->get(route('assessors.index'))
            ->assertOk()
            ->assertSee('Asesor Lingkup A')
            ->assertDontSee('Asesor Lingkup B');

        $this->actingAs($adminTuk)->get(route('assessors.show', $assessorB))->assertForbidden();

        $asesorUser = $this->userWithRole(UserRole::Asesor);
        $ownAssessor = Assessor::factory()->create([
            'user_id' => $asesorUser->id,
            'mitra_id' => $mitraA->id,
            'tuk_id' => $tukA->id,
            'name' => 'Asesor Pemilik Akun',
        ]);

        $this->actingAs($asesorUser)
            ->get(route('assessors.index'))
            ->assertOk()
            ->assertSee('Asesor Pemilik Akun')
            ->assertDontSee('Asesor Lingkup B');

        $this->actingAs($asesorUser)->get(route('assessors.show', $assessorA))->assertForbidden();
        $this->actingAs($asesorUser)->get(route('assessors.show', $ownAssessor))->assertOk();

        $direktur = $this->userWithRole(UserRole::Direktur);

        $this->actingAs($direktur)
            ->get(route('assessors.index'))
            ->assertOk()
            ->assertSee('Asesor Lingkup A')
            ->assertSee('Asesor Lingkup B');
    }

    public function test_status_transitions_require_reason_and_are_audited(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);
        $assessor = Assessor::factory()->create([
            'status' => AssessorStatus::Active,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->patch(route('assessors.status', $assessor), ['status' => AssessorStatus::Archived->value])
            ->assertSessionHasErrors('reason');

        $this->assertSame(AssessorStatus::Active, $assessor->fresh()->status);

        $this->actingAs($admin)
            ->patch(route('assessors.status', $assessor), [
                'status' => AssessorStatus::Suspended->value,
                'reason' => 'Sedang dalam evaluasi kinerja.',
            ])
            ->assertSessionHasNoErrors();

        $assessor->refresh();
        $this->assertSame(AssessorStatus::Suspended, $assessor->status);
        $this->assertFalse($assessor->is_active);

        $this->actingAs($admin)
            ->patch(route('assessors.status', $assessor), ['status' => AssessorStatus::Active->value])
            ->assertSessionHasNoErrors();

        $assessor->refresh();
        $this->assertSame(AssessorStatus::Active, $assessor->status);
        $this->assertTrue($assessor->is_active);

        $logs = AuditLog::query()->where('action', 'assessor.status_changed')->get();
        $this->assertCount(2, $logs);
        $this->assertSame(AssessorStatus::Active->value, $logs->first()->old_values['status']);
        $this->assertSame(AssessorStatus::Suspended->value, $logs->first()->new_values['status']);
    }

    public function test_qualifications_can_be_managed_and_are_scoped_to_assessor(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);
        $assessorA = Assessor::factory()->create();
        $assessorB = Assessor::factory()->create();

        $this->actingAs($admin)
            ->post(route('assessors.qualifications.store', $assessorA), [
                'type' => 'sertifikasi',
                'name' => 'Sertifikat Asesor Kompetensi',
                'document_number' => 'KUAL-001',
                'issuer' => 'BNSP',
                'issued_at' => '2025-01-01',
                'expires_at' => '2028-01-01',
                'is_active' => '1',
                'notes' => 'Sesuai bidang.',
            ])
            ->assertRedirect(route('assessors.qualifications.index', $assessorA));

        $qualification = $assessorA->qualifications()->firstOrFail();
        $this->assertSame('Sertifikat Kompetensi', $qualification->typeLabel());
        $this->assertDatabaseHas('audit_logs', ['action' => 'assessor.qualification_created', 'entity_id' => $assessorA->id]);

        // IDOR: kualifikasi milik asesor A tidak dapat diubah melalui asesor B.
        $this->actingAs($admin)
            ->put(route('assessors.qualifications.update', [$assessorB, $qualification->id]), [
                'type' => 'sertifikasi',
                'name' => 'Bocor',
            ])
            ->assertNotFound();

        $this->actingAs($admin)
            ->put(route('assessors.qualifications.update', [$assessorA, $qualification->id]), [
                'type' => 'lisensi',
                'name' => 'Lisensi Asesor Diperbarui',
                'document_number' => 'KUAL-001',
                'is_active' => '0',
            ])
            ->assertRedirect(route('assessors.qualifications.index', $assessorA));

        $qualification->refresh();
        $this->assertSame('lisensi', $qualification->type);
        $this->assertSame('Lisensi Asesor Diperbarui', $qualification->name);
        $this->assertFalse($qualification->is_active);

        $this->actingAs($admin)
            ->delete(route('assessors.qualifications.destroy', [$assessorA, $qualification->id]))
            ->assertRedirect(route('assessors.qualifications.index', $assessorA));

        $this->assertDatabaseMissing('assessor_qualifications', ['id' => $qualification->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'assessor.qualification_deleted']);
    }

    public function test_scheme_authorizations_can_be_granted_updated_and_deactivated(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);
        $assessor = Assessor::factory()->create();
        $scheme = Scheme::factory()->create(['name' => 'Skema Uji']);
        $otherScheme = Scheme::factory()->create(['name' => 'Skema Lain']);

        $this->actingAs($admin)
            ->post(route('assessors.schemes.store', $assessor), [
                'scheme_id' => $scheme->id,
                'assigned_at' => '2026-01-01',
                'expires_at' => '2028-12-31',
                'is_active' => '1',
            ])
            ->assertRedirect(route('assessors.schemes.index', $assessor));

        $authorization = $assessor->assessorSchemes()->firstOrFail();
        $this->assertSame($scheme->id, $authorization->scheme_id);
        $this->assertTrue($authorization->is_active);
        $this->assertDatabaseHas('audit_logs', ['action' => 'assessor.scheme_authorized', 'entity_id' => $assessor->id]);

        $this->actingAs($admin)
            ->post(route('assessors.schemes.store', $assessor), [
                'scheme_id' => $scheme->id,
            ])
            ->assertSessionHasErrors('scheme_id');

        $this->actingAs($admin)
            ->put(route('assessors.schemes.update', [$assessor, $authorization->id]), [
                'scheme_id' => $otherScheme->id,
                'assigned_at' => '2026-02-01',
                'expires_at' => '2029-12-31',
                'is_active' => '1',
            ])
            ->assertRedirect(route('assessors.schemes.index', $assessor));

        $authorization->refresh();
        $this->assertSame($otherScheme->id, $authorization->scheme_id);

        $this->actingAs($admin)
            ->delete(route('assessors.schemes.destroy', [$assessor, $authorization->id]))
            ->assertRedirect(route('assessors.schemes.index', $assessor));

        $this->assertDatabaseHas('assessor_schemes', ['id' => $authorization->id, 'is_active' => false]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'assessor.scheme_deactivated']);
    }

    public function test_assessor_documents_are_private_validated_and_audited(): void
    {
        Storage::fake('local');

        $admin = $this->userWithRole(UserRole::AdminLsp);
        $assessor = Assessor::factory()->create();

        $this->actingAs($admin)
            ->post(route('assessors.documents.store', $assessor), [
                'type' => 'assessor_sertifikat',
                'document' => UploadedFile::fake()->create('sertifikat.pdf', 100, 'application/pdf'),
                'notes' => 'Dokumen sertifikat.',
            ])
            ->assertRedirect(route('assessors.documents.index', $assessor));

        $document = $assessor->documents()->firstOrFail();
        $this->assertTrue($document->is_private);
        $this->assertSame('local', $document->disk);
        Storage::disk('local')->assertExists($document->path);
        $this->assertStringStartsWith("assessors/{$assessor->id}/documents/", $document->path);
        $this->assertDatabaseHas('audit_logs', ['action' => 'assessor.document_uploaded', 'entity_id' => $assessor->id]);

        $this->actingAs($admin)
            ->post(route('assessors.documents.store', $assessor), [
                'type' => 'assessor_pendukung',
                'document' => UploadedFile::fake()->create('malware.exe', 10, 'application/x-msdownload'),
            ])
            ->assertSessionHasErrors('document');

        $this->assertSame(1, $assessor->documents()->count());
    }

    public function test_private_assessor_document_requires_authorization_and_can_be_verified_and_deleted(): void
    {
        Storage::fake('local');

        $admin = $this->userWithRole(UserRole::AdminLsp);
        $assessorA = Assessor::factory()->create();
        $assessorB = Assessor::factory()->create();

        $path = "assessors/{$assessorA->id}/documents/privat.pdf";
        Storage::disk('local')->put($path, 'isi rahasia');

        $document = $assessorA->documents()->create([
            'category' => 'assessor_sertifikat',
            'disk' => 'local',
            'path' => $path,
            'original_name' => 'privat.pdf',
            'mime_type' => 'application/pdf',
            'size' => 11,
            'is_private' => true,
            'uploaded_by' => $admin->id,
            'metadata' => ['verification_status' => DocumentStatus::Pending->value],
        ]);

        $this->actingAs($admin)
            ->get(route('assessors.documents.download', [$assessorB, $document->id]))
            ->assertNotFound();

        $this->actingAs($admin)
            ->get(route('assessors.documents.download', [$assessorA, $document->id]))
            ->assertOk();

        $this->actingAs($admin)
            ->patch(route('assessors.documents.verify', [$assessorA, $document->id]), [
                'verification_status' => DocumentStatus::Valid->value,
                'verification_notes' => 'Sesuai persyaratan.',
            ])
            ->assertSessionHasNoErrors();

        $document->refresh();
        $this->assertSame(DocumentStatus::Valid->value, $document->metadata['verification_status']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'assessor.document_verified']);

        $this->actingAs($admin)
            ->delete(route('assessors.documents.destroy', [$assessorA, $document->id]))
            ->assertRedirect(route('assessors.documents.index', $assessorA));

        $this->assertDatabaseMissing('file_attachments', ['id' => $document->id]);
        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseHas('audit_logs', ['action' => 'assessor.document_deleted']);
    }

    public function test_assessor_with_operational_history_cannot_be_archived_but_clean_assessor_can(): void
    {
        $superadmin = $this->userWithRole(UserRole::Superadmin);
        $admin = $this->userWithRole(UserRole::AdminLsp);

        $usedAssessor = Assessor::factory()->create();
        $schedule = AssessmentSchedule::factory()->create();
        ScheduleAssessor::create([
            'assessment_schedule_id' => $schedule->id,
            'assessor_id' => $usedAssessor->id,
            'role' => 'lead',
        ]);

        $this->assertTrue($usedAssessor->hasOperationalHistory());
        $this->assertFalse($superadmin->can('delete', $usedAssessor));

        $this->actingAs($superadmin)
            ->delete(route('assessors.destroy', $usedAssessor))
            ->assertForbidden();

        $cleanAssessor = Assessor::factory()->create();
        $this->assertTrue($superadmin->can('delete', $cleanAssessor));
        $this->assertFalse($admin->can('delete', $cleanAssessor));

        $this->actingAs($admin)
            ->delete(route('assessors.destroy', $cleanAssessor))
            ->assertForbidden();

        $this->actingAs($superadmin)
            ->delete(route('assessors.destroy', $cleanAssessor))
            ->assertRedirect(route('assessors.index'));

        $this->assertSoftDeleted('assessors', ['id' => $cleanAssessor->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'assessor.archived', 'entity_id' => $cleanAssessor->id]);
    }

    public function test_assessor_pages_render_for_authorized_administrator(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);
        $assessor = Assessor::factory()->create();

        $this->actingAs($admin)->get(route('assessors.index'))->assertOk()->assertSee($assessor->name);
        $this->actingAs($admin)->get(route('assessors.create'))->assertOk();
        $this->actingAs($admin)->get(route('assessors.show', $assessor))->assertOk()->assertSee($assessor->name);
        $this->actingAs($admin)->get(route('assessors.edit', $assessor))->assertOk();
        $this->actingAs($admin)->get(route('assessors.qualifications.index', $assessor))->assertOk();
        $this->actingAs($admin)->get(route('assessors.schemes.index', $assessor))->assertOk();
        $this->actingAs($admin)->get(route('assessors.documents.index', $assessor))->assertOk();
        $this->actingAs($admin)->get(route('assessors.activity', $assessor))->assertOk();
    }

    public function test_regressions_login_dashboard_and_tuk_still_work(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);

        $this->get(route('login'))->assertOk();
        $this->actingAs($admin)->get(route('dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('tuks.index'))->assertOk();
        $this->actingAs($admin)->get(route('mitras.index'))->assertOk();
    }

    private function userWithRole(UserRole $role, array $attributes = []): User
    {
        return User::factory()->withRole($role)->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function assessorPayload(array $overrides = []): array
    {
        return array_merge([
            'registration_number' => 'ASR-UJI-'.fake()->unique()->numerify('####'),
            'name' => 'Asesor Uji Sprint Delapan',
            'title' => 'S.Kom.',
            'email' => 'asesor.uji@example.test',
            'phone' => '081234567890',
            'national_id' => fake()->unique()->numerify('################'),
            'address' => 'Jl. Pengujian No. 8',
            'certificate_number' => 'SERT-ASR-'.fake()->unique()->numerify('####'),
            'certified_at' => '2025-01-01',
            'certificate_expires_at' => '2028-12-31',
            'notes' => 'Data pengujian Sprint 08.',
        ], $overrides);
    }
}
