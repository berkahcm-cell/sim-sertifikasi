<?php

namespace Tests\Feature\Registration;

use App\Enums\Apl02Status;
use App\Enums\DocumentStatus;
use App\Enums\FormStatus;
use App\Enums\MitraStatus;
use App\Enums\RegistrationStatus;
use App\Enums\SchemeStatus;
use App\Enums\TukStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Registration\Models\Apl01Document;
use App\Modules\Registration\Models\Apl01Form;
use App\Modules\Registration\Models\Apl01Requirement;
use App\Modules\Registration\Models\Apl02Form;
use App\Modules\Registration\Models\Registration;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdministrativeVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_admin_sees_administrative_checklist_and_decision_panel(): void
    {
        [$admin, $registration] = $this->submittedRegistration();

        $this->actingAs($admin)
            ->get(route('registrations.show', $registration))
            ->assertOk()
            ->assertSee('Verifikasi Administrasi')
            ->assertSee('Identitas Asesi')
            ->assertSee('Formulir APL-01')
            ->assertSee('Formulir APL-02')
            ->assertSee('Dokumen Persyaratan')
            ->assertSee('Kesesuaian Skema dan TUK')
            ->assertSee('Keputusan Administrasi')
            ->assertSee('Simpan Keputusan Administrasi');
    }

    public function test_approval_is_rejected_when_checklist_is_incomplete(): void
    {
        [$admin, $registration] = $this->submittedRegistration();

        $this->actingAs($admin)
            ->patch(route('registrations.administration', $registration), [
                'decision' => 'approve',
            ])
            ->assertSessionHasErrors('decision');

        $this->assertSame(RegistrationStatus::Submitted, $registration->fresh()->status);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'registration.administrative_verification']);
    }

    public function test_admin_can_approve_administration_when_all_components_are_complete(): void
    {
        [$admin, $registration, $asis] = $this->readyRegistration();

        $this->actingAs($admin)
            ->patch(route('registrations.administration', $registration), [
                'decision' => 'approve',
                'notes' => 'Seluruh berkas administrasi sesuai.',
            ])
            ->assertRedirect(route('registrations.show', $registration))
            ->assertSessionHasNoErrors();

        $registration->refresh();

        $this->assertSame(RegistrationStatus::Verified, $registration->status);
        $this->assertNotNull($registration->verified_at);
        $this->assertSame($admin->id, $registration->verified_by);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'registration.administrative_verification',
            'entity_id' => $registration->id,
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $asis->id,
            'type' => 'registration.verified',
        ]);
    }

    public function test_approval_is_rejected_when_required_document_is_not_valid(): void
    {
        [$admin, $registration] = $this->readyRegistration(documentStatus: DocumentStatus::Pending);

        $this->actingAs($admin)
            ->patch(route('registrations.administration', $registration), [
                'decision' => 'approve',
            ])
            ->assertSessionHasErrors('decision');

        $this->assertSame(RegistrationStatus::Submitted, $registration->fresh()->status);
    }

    public function test_approval_is_rejected_when_scheme_or_tuk_is_inactive(): void
    {
        [$admin, $registration] = $this->readyRegistration();
        $registration->scheme->forceFill([
            'status' => SchemeStatus::Inactive,
            'is_active' => false,
        ])->save();

        $this->actingAs($admin)
            ->patch(route('registrations.administration', $registration), [
                'decision' => 'approve',
            ])
            ->assertSessionHasErrors('decision');

        $this->assertSame(RegistrationStatus::Submitted, $registration->fresh()->status);
    }

    public function test_admin_can_return_registration_for_revision_with_documented_notes(): void
    {
        [$admin, $registration] = $this->readyRegistration();

        $this->actingAs($admin)
            ->patch(route('registrations.administration', $registration), [
                'decision' => 'revision',
            ])
            ->assertSessionHasErrors('notes');

        $this->actingAs($admin)
            ->patch(route('registrations.administration', $registration), [
                'decision' => 'revision',
                'notes' => 'APL-01 perlu diperbarui pada bagian data pekerjaan.',
            ])
            ->assertRedirect(route('registrations.show', $registration))
            ->assertSessionHasNoErrors();

        $registration->refresh();

        $this->assertSame(RegistrationStatus::Revision, $registration->status);
        $this->assertSame('APL-01 perlu diperbarui pada bagian data pekerjaan.', $registration->revision_notes);
        $this->assertDatabaseHas('registration_status_histories', [
            'registration_id' => $registration->id,
            'to_status' => RegistrationStatus::Revision->value,
        ]);
    }

    public function test_admin_can_reject_registration_with_reason(): void
    {
        [$admin, $registration] = $this->readyRegistration();

        $this->actingAs($admin)
            ->patch(route('registrations.administration', $registration), [
                'decision' => 'reject',
            ])
            ->assertSessionHasErrors('notes');

        $this->actingAs($admin)
            ->patch(route('registrations.administration', $registration), [
                'decision' => 'reject',
                'notes' => 'Dokumen identitas tidak dapat diverifikasi.',
            ])
            ->assertSessionHasNoErrors();

        $registration->refresh();

        $this->assertSame(RegistrationStatus::Rejected, $registration->status);
        $this->assertSame('Dokumen identitas tidak dapat diverifikasi.', $registration->rejection_reason);
    }

    public function test_administration_decision_requires_submitted_or_under_review_status(): void
    {
        [$admin, $registration] = $this->readyRegistration();
        $registration->forceFill(['status' => RegistrationStatus::Draft])->save();

        $this->actingAs($admin)
            ->patch(route('registrations.administration', $registration), [
                'decision' => 'approve',
            ])
            ->assertSessionHasErrors('decision');

        $this->assertSame(RegistrationStatus::Draft, $registration->fresh()->status);
    }

    public function test_administration_decision_requires_lsp_verification_authority(): void
    {
        [, $registration] = $this->readyRegistration();

        $asesi = User::factory()->withRole(UserRole::Asesi)->create();
        $adminMitra = User::factory()->withRole(UserRole::AdminMitra)->create([
            'mitra_id' => $registration->mitra_id,
        ]);

        $this->actingAs($asesi)
            ->patch(route('registrations.administration', $registration), ['decision' => 'approve'])
            ->assertForbidden();

        $this->actingAs($adminMitra)
            ->patch(route('registrations.administration', $registration), ['decision' => 'approve'])
            ->assertForbidden();

        $this->assertSame(RegistrationStatus::Submitted, $registration->fresh()->status);
    }

    /**
     * @return array{0: User, 1: Registration}
     */
    private function submittedRegistration(): array
    {
        $asis = User::factory()->withRole(UserRole::Asesi)->create();
        $applicant = Applicant::factory()->create(['user_id' => $asis->id]);
        $mitra = Mitra::factory()->create([
            'status' => MitraStatus::Active,
            'is_active' => true,
        ]);
        $tuk = Tuk::factory()->create([
            'mitra_id' => $mitra->id,
            'status' => TukStatus::Active,
            'is_active' => true,
        ]);
        $scheme = Scheme::factory()->create();
        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();

        $registration = Registration::factory()->submitted()->create([
            'applicant_id' => $applicant->id,
            'scheme_id' => $scheme->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
        ]);

        return [$admin, $registration];
    }

    /**
     * @return array{0: User, 1: Registration, 2: User}
     */
    private function readyRegistration(DocumentStatus $documentStatus = DocumentStatus::Valid): array
    {
        [$admin, $registration] = $this->submittedRegistration();

        $apl01 = Apl01Form::factory()->create([
            'registration_id' => $registration->id,
            'applicant_id' => $registration->applicant_id,
            'form_number' => 'APL01/'.$registration->registration_number,
            'status' => FormStatus::Verified,
        ]);

        Apl02Form::factory()->create([
            'registration_id' => $registration->id,
            'applicant_id' => $registration->applicant_id,
            'apl01_form_id' => $apl01->id,
            'scheme_id' => $registration->scheme_id,
            'scheme_version_id' => $registration->scheme_version_id,
            'form_number' => 'APL02/'.$registration->registration_number,
            'status' => Apl02Status::Accepted,
        ]);

        $requirement = Apl01Requirement::factory()->create([
            'scheme_id' => $registration->scheme_id,
            'code' => 'ktp',
            'name' => 'Kartu Tanda Penduduk',
            'is_required' => true,
            'is_active' => true,
        ]);

        Apl01Document::create([
            'registration_id' => $registration->id,
            'apl01_form_id' => $apl01->id,
            'apl01_requirement_id' => $requirement->id,
            'document_type' => 'ktp',
            'title' => 'Kartu Tanda Penduduk',
            'file_path' => 'apl01/'.$registration->id.'/documents/ktp.pdf',
            'original_name' => 'ktp.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
            'checksum' => str_repeat('a', 64),
            'version' => 1,
            'is_current' => true,
            'status' => $documentStatus,
            'uploaded_by' => $registration->applicant?->user_id,
        ]);

        return [$admin, $registration, $registration->applicant->user];
    }
}
