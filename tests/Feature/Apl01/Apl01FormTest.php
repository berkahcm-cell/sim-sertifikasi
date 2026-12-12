<?php

namespace Tests\Feature\Apl01;

use App\Enums\DocumentStatus;
use App\Enums\FormStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Registration\Models\Apl01Document;
use App\Modules\Registration\Models\Apl01Form;
use App\Modules\Registration\Models\Apl01Requirement;
use App\Modules\Registration\Models\Apl01Verification;
use App\Modules\Registration\Models\DocumentVerification;
use App\Modules\Registration\Models\Registration;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Apl01FormTest extends TestCase
{
    use RefreshDatabase;

    private static int $applicantSequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
        Storage::fake('local');
    }

    public function test_asesi_can_create_form_linked_to_registration_and_prefill_profile(): void
    {
        [$user, $registration, $requirement] = $this->makeRegistration();

        $response = $this->actingAs($user)->post(route('apl01.my.store', ['registration' => $registration]));

        $form = $registration->fresh()->apl01Form;

        $this->assertNotNull($form);
        $response->assertRedirect(route('apl01.my.edit', ['registration' => $registration]));
        $this->assertSame(FormStatus::Draft, $form->status);
        $this->assertSame('APL01/'.$registration->registration_number, $form->form_number);
        $this->assertSame($registration->applicant_id, $form->applicant_id);
        $this->assertSame('Budi Santoso', $form->personalData()['name']);
        $this->assertSame($registration->applicant->nik, $form->personalData()['nik']);
        $this->assertSame('employed', $form->employmentData()['status']);
        $this->assertSame('PT Contoh Jaya', $form->employmentData()['company_name']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'apl01.created', 'entity_id' => $form->id]);
        $this->assertDatabaseHas('apl01_verifications', [
            'apl01_form_id' => $form->id,
            'verification_status' => FormStatus::Draft->value,
        ]);
        $this->assertDatabaseHas('apl01_requirements', ['id' => $requirement->id]);
    }

    public function test_one_active_form_per_registration_is_enforced(): void
    {
        [$user, $registration] = $this->makeRegistration();

        $this->actingAs($user)->post(route('apl01.my.store', ['registration' => $registration]))->assertRedirect();
        $this->actingAs($user)
            ->post(route('apl01.my.store', ['registration' => $registration]))
            ->assertSessionHasErrors('apl01');

        $this->assertSame(1, Apl01Form::query()->where('registration_id', $registration->id)->count());
    }

    public function test_form_cannot_be_created_before_registration_has_a_number(): void
    {
        [$user, $registration] = $this->makeRegistration(['registration_number' => null]);

        $this->actingAs($user)
            ->post(route('apl01.my.store', ['registration' => $registration]))
            ->assertSessionHasErrors('apl01');

        $this->assertDatabaseCount('apl01_forms', 0);
    }

    public function test_form_creation_requires_correct_role_and_ownership(): void
    {
        [, $registration] = $this->makeRegistration();
        $adminMitra = User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => $registration->mitra_id]);
        $otherAsesi = User::factory()->withRole(UserRole::Asesi)->create();
        Applicant::factory()->create(['user_id' => $otherAsesi->id]);

        $this->actingAs($adminMitra)
            ->post(route('apl01.my.store', ['registration' => $registration]))
            ->assertForbidden();

        $this->actingAs($otherAsesi)
            ->post(route('apl01.my.store', ['registration' => $registration]))
            ->assertForbidden();

        $this->assertDatabaseCount('apl01_forms', 0);
    }

    public function test_draft_can_be_saved_and_invalid_personal_data_is_rejected(): void
    {
        [$user, $registration] = $this->makeRegistration();
        $form = $this->createForm($user, $registration);

        $this->actingAs($user)->put(route('apl01.my.update', ['registration' => $registration]), [
            'personal' => $this->personal(['email' => 'bukan-email', 'birth_date' => now()->addYear()->toDateString()]),
            'employment' => $this->employment(),
            'purpose' => 'initial',
        ])->assertSessionHasErrors(['personal.email', 'personal.birth_date']);

        $this->actingAs($user)->put(route('apl01.my.update', ['registration' => $registration]), [
            'personal' => $this->personal(['name' => 'Budi Diperbarui']),
            'employment' => $this->employment(),
            'purpose' => 'renewal',
        ])->assertSessionHasNoErrors();

        $form->refresh();
        $this->assertSame('Budi Diperbarui', $form->personalData()['name']);
        $this->assertSame('renewal', $form->purpose);
        $this->assertDatabaseHas('audit_logs', ['action' => 'apl01.updated', 'entity_id' => $form->id]);
    }

    public function test_employment_validation_rejects_invalid_status_and_year_value(): void
    {
        [$user, $registration] = $this->makeRegistration();
        $this->createForm($user, $registration);

        $this->actingAs($user)->put(route('apl01.my.update', ['registration' => $registration]), [
            'personal' => $this->personal(),
            'employment' => $this->employment(['status' => 'tidak_ada', 'years_worked' => 'sepuluh']),
            'purpose' => 'initial',
        ])->assertSessionHasErrors(['employment.status', 'employment.years_worked']);
    }

    public function test_submission_requires_statement_and_required_documents(): void
    {
        [$user, $registration, $requirement] = $this->makeRegistration();
        $form = $this->createForm($user, $registration);
        $this->fillDraft($user, $registration);

        $this->actingAs($user)
            ->post(route('apl01.my.submit', ['registration' => $registration]), ['agreement' => '1'])
            ->assertSessionHasErrors('apl01');

        $this->assertSame(FormStatus::Draft, $form->fresh()->status);
        $this->assertNull($form->fresh()->submitted_at);

        $this->uploadDocument($user, $registration, $requirement);

        $this->actingAs($user)
            ->post(route('apl01.my.submit', ['registration' => $registration]), ['agreement' => '1'])
            ->assertRedirect(route('apl01.my.show', ['registration' => $registration]));

        $form->refresh();
        $this->assertSame(FormStatus::Submitted, $form->status);
        $this->assertNotNull($form->submitted_at);
        $this->assertNotNull($form->statement_accepted_at);
        $this->assertSame($user->id, $form->statement_accepted_by);
        $this->assertTrue(data_get($form->data, 'statement.accepted'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'apl01.submitted', 'entity_id' => $form->id]);
        $this->assertDatabaseHas('notifications', ['user_id' => $user->id, 'type' => 'apl01.submitted']);
    }

    public function test_submission_rejects_employee_data_when_required_fields_are_missing(): void
    {
        [$user, $registration, $requirement] = $this->makeRegistration();
        $this->createForm($user, $registration);
        $this->fillDraft($user, $registration, [
            'employment' => $this->employment(['company_address' => null, 'company_phone' => null]),
        ]);
        $this->uploadDocument($user, $registration, $requirement);

        $this->actingAs($user)
            ->post(route('apl01.my.submit', ['registration' => $registration]), ['agreement' => '1'])
            ->assertSessionHasErrors('apl01');
    }

    public function test_valid_document_is_stored_privately_and_invalid_files_are_rejected(): void
    {
        [$user, $registration, $requirement] = $this->makeRegistration();
        $this->createForm($user, $registration);

        $this->actingAs($user)->post(route('apl01.my.documents.store', ['registration' => $registration]), [
            'requirement_id' => $requirement->id,
            'document' => UploadedFile::fake()->create('ktp.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $document = Apl01Document::query()->firstOrFail();
        $this->assertSame($registration->id, $document->registration_id);
        $this->assertSame($requirement->id, $document->apl01_requirement_id);
        $this->assertSame(DocumentStatus::Pending, $document->status);
        $this->assertTrue($document->is_current);
        $this->assertStringStartsWith("apl01/{$registration->id}/documents/", $document->file_path);
        $this->assertStringNotContainsString('public', $document->file_path);
        Storage::disk('local')->assertExists($document->file_path);
        $this->assertDatabaseHas('audit_logs', ['action' => 'apl01.document_uploaded', 'entity_id' => $document->apl01_form_id]);

        $this->actingAs($user)->post(route('apl01.my.documents.store', ['registration' => $registration]), [
            'requirement_id' => $requirement->id,
            'document' => UploadedFile::fake()->create('script.php', 10, 'application/x-php'),
        ])->assertSessionHasErrors('document');

        $this->actingAs($user)->post(route('apl01.my.documents.store', ['registration' => $registration]), [
            'requirement_id' => $requirement->id,
            'document' => UploadedFile::fake()->create('besar.pdf', 6000, 'application/pdf'),
        ])->assertSessionHasErrors('document');

        $this->assertSame(1, Apl01Document::query()->count());
    }

    public function test_document_replacement_keeps_previous_version_for_audit(): void
    {
        [$user, $registration, $requirement] = $this->makeRegistration();
        $this->createForm($user, $registration);

        $this->uploadDocument($user, $registration, $requirement, 'ktp-awal.pdf');
        $first = Apl01Document::query()->firstOrFail();

        $this->uploadDocument($user, $registration, $requirement, 'ktp-baru.pdf');
        $second = Apl01Document::query()->latest('id')->firstOrFail();

        $this->assertSame(1, $first->version);
        $this->assertFalse($first->fresh()->is_current);
        $this->assertSame(2, $second->version);
        $this->assertTrue($second->is_current);
        $this->assertSame(2, Apl01Document::query()->count());
        $this->assertSame(1, Apl01Document::query()->where('is_current', true)->count());
    }

    public function test_draft_document_can_be_deleted_and_file_is_removed(): void
    {
        [$user, $registration, $requirement] = $this->makeRegistration();
        $this->createForm($user, $registration);
        $this->uploadDocument($user, $registration, $requirement);

        $document = Apl01Document::query()->firstOrFail();
        $path = $document->file_path;

        $this->actingAs($user)
            ->delete(route('apl01.my.documents.destroy', ['registration' => $registration, 'document' => $document->id]))
            ->assertRedirect(route('apl01.my.edit', ['registration' => $registration]));

        $this->assertDatabaseMissing('apl01_documents', ['id' => $document->id]);
        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseHas('audit_logs', ['action' => 'apl01.document_deleted', 'entity_id' => $document->apl01_form_id]);
    }

    public function test_private_document_preview_and_download_are_authorized(): void
    {
        [$user, $registration, $requirement] = $this->makeRegistration();
        $this->createForm($user, $registration);
        $this->uploadDocument($user, $registration, $requirement);

        $document = Apl01Document::query()->firstOrFail();
        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();
        [$otherUser] = $this->makeRegistration();

        $this->actingAs($user)
            ->get(route('apl01.my.documents.preview', ['registration' => $registration, 'document' => $document->id]))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('apl01.my.documents.download', ['registration' => $registration, 'document' => $document->id]))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('apl01.documents.download', [$document->apl01_form_id, $document->id]))
            ->assertOk();

        $this->actingAs($otherUser)
            ->get(route('apl01.my.documents.download', ['registration' => $registration, 'document' => $document->id]))
            ->assertForbidden();
    }

    public function test_submitted_form_is_locked_until_revision_is_requested(): void
    {
        [$user, $registration, $requirement] = $this->makeRegistration();
        $this->createForm($user, $registration);
        $this->fillDraft($user, $registration);
        $this->uploadDocument($user, $registration, $requirement);
        $this->submitForm($user, $registration);

        $form = $registration->fresh()->apl01Form;
        $snapshot = $form->personalData();

        $this->actingAs($user)->put(route('apl01.my.update', ['registration' => $registration]), [
            'personal' => $this->personal(['name' => 'Tidak Boleh Berubah']),
            'employment' => $this->employment(),
            'purpose' => 'initial',
        ])->assertSessionHasErrors('apl01');

        $this->actingAs($user)->post(route('apl01.my.documents.store', ['registration' => $registration]), [
            'requirement_id' => $requirement->id,
            'document' => UploadedFile::fake()->create('ganti.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('document');

        $this->assertSame($snapshot, $form->fresh()->personalData());
    }

    public function test_admin_can_request_revision_and_asesi_can_resubmit(): void
    {
        [$user, $registration, $requirement] = $this->makeRegistration(['status' => RegistrationStatus::Submitted]);
        $this->createForm($user, $registration);
        $this->fillDraft($user, $registration);
        $this->uploadDocument($user, $registration, $requirement);
        $this->submitForm($user, $registration);

        $form = $registration->fresh()->apl01Form;
        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();

        $this->actingAs($admin)->patch(route('apl01.status', $form), [
            'status' => FormStatus::Revision->value,
            'notes' => 'Alamat perusahaan belum lengkap.',
        ])->assertRedirect(route('apl01.show', $form));

        $form->refresh();
        $this->assertSame(FormStatus::Revision, $form->status);
        $this->assertSame('Alamat perusahaan belum lengkap.', $form->review_notes);
        $this->assertDatabaseHas('apl01_verifications', [
            'apl01_form_id' => $form->id,
            'verification_status' => FormStatus::Revision->value,
            'notes' => 'Alamat perusahaan belum lengkap.',
        ]);
        $this->assertDatabaseHas('notifications', ['user_id' => $user->id, 'type' => 'apl01.revision']);

        $this->actingAs($user)
            ->get(route('apl01.my.edit', ['registration' => $registration]))
            ->assertOk()
            ->assertSee('Alamat perusahaan belum lengkap.');

        $this->fillDraft($user, $registration);
        $this->submitForm($user, $registration);

        $this->assertSame(FormStatus::Submitted, $form->fresh()->status);
    }

    public function test_admin_can_verify_form_without_auto_verifying_registration(): void
    {
        [$user, $registration, $requirement] = $this->makeRegistration(['status' => RegistrationStatus::Submitted]);
        $this->createForm($user, $registration);
        $this->fillDraft($user, $registration);
        $this->uploadDocument($user, $registration, $requirement);
        $this->submitForm($user, $registration);

        $form = $registration->fresh()->apl01Form;
        $document = Apl01Document::query()->firstOrFail();
        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();

        $this->actingAs($admin)->patch(route('apl01.status', $form), [
            'status' => FormStatus::Verified->value,
            'notes' => 'Dokumen lengkap dan sesuai.',
        ])->assertRedirect(route('apl01.show', $form));

        $this->assertSame(FormStatus::Verified, $form->fresh()->status);
        $this->assertSame(DocumentStatus::Valid, $document->fresh()->status);
        $this->assertSame(1, DocumentVerification::query()->where('apl01_document_id', $document->id)->count());
        $this->assertSame(RegistrationStatus::Submitted, $registration->fresh()->status);
        $this->assertDatabaseHas('notifications', ['user_id' => $user->id, 'type' => 'apl01.verified']);
    }

    public function test_admin_can_reject_form_and_reason_is_required(): void
    {
        [$user, $registration, $requirement] = $this->makeRegistration();
        $this->createForm($user, $registration);
        $this->fillDraft($user, $registration);
        $this->uploadDocument($user, $registration, $requirement);
        $this->submitForm($user, $registration);

        $form = $registration->fresh()->apl01Form;
        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();

        $this->actingAs($admin)->patch(route('apl01.status', $form), [
            'status' => FormStatus::Rejected->value,
        ])->assertSessionHasErrors('notes');

        $this->actingAs($admin)->patch(route('apl01.status', $form), [
            'status' => FormStatus::Rejected->value,
            'notes' => 'Data tidak dapat diverifikasi.',
        ])->assertSessionHasNoErrors();

        $this->assertSame(FormStatus::Rejected, $form->fresh()->status);
        $this->assertSame(FormStatus::Rejected, $form->fresh()->status);
    }

    public function test_invalid_status_transition_is_rejected(): void
    {
        [$user, $registration] = $this->makeRegistration();
        $form = $this->createForm($user, $registration);
        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();

        $this->actingAs($admin)->patch(route('apl01.status', $form), [
            'status' => FormStatus::Verified->value,
            'notes' => 'Belum diajukan.',
        ])->assertSessionHasErrors('status');

        $this->assertSame(FormStatus::Draft, $form->fresh()->status);
    }

    public function test_snapshots_versions_and_status_history_are_recorded(): void
    {
        [$user, $registration, $requirement] = $this->makeRegistration();
        $this->createForm($user, $registration);
        $this->fillDraft($user, $registration);
        $this->uploadDocument($user, $registration, $requirement);
        $this->submitForm($user, $registration);

        $form = $registration->fresh()->apl01Form;

        $this->assertSame($form->personalData(), $form->personal_data_snapshot);
        $this->assertSame($form->employmentData(), $form->employment_data);
        $this->assertSame('1.0', $form->form_version);
        $this->assertSame('1.0', $form->statement_version);
        $this->assertSame(
            [FormStatus::Draft->value, FormStatus::Submitted->value],
            Apl01Verification::query()
                ->where('apl01_form_id', $form->id)
                ->orderBy('id')
                ->pluck('verification_status')
                ->map->value
                ->all(),
        );
    }

    public function test_cross_asesi_access_and_idor_are_denied(): void
    {
        [$owner, $registration, $requirement] = $this->makeRegistration();
        $this->createForm($owner, $registration);
        $this->uploadDocument($owner, $registration, $requirement);
        $form = $registration->fresh()->apl01Form;
        $document = Apl01Document::query()->firstOrFail();

        [$otherUser] = $this->makeRegistration();

        $this->actingAs($otherUser)
            ->get(route('apl01.my.show', ['registration' => $registration]))
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->put(route('apl01.my.update', ['registration' => $registration]), [
                'personal' => $this->personal(),
                'employment' => $this->employment(),
                'purpose' => 'initial',
            ])->assertForbidden();

        $this->actingAs($otherUser)
            ->get(route('apl01.my.documents.download', ['registration' => $registration, 'document' => $document->id]))
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->get(route('apl01.show', $form))
            ->assertForbidden();
    }

    public function test_admin_mitra_and_tuk_can_only_read_forms_inside_their_scope(): void
    {
        [$ownerA, $registrationA, $requirementA] = $this->makeRegistration();
        $this->createForm($ownerA, $registrationA);
        $this->uploadDocument($ownerA, $registrationA, $requirementA);

        [$ownerB, $registrationB] = $this->makeRegistration();
        $formB = $this->createForm($ownerB, $registrationB);

        $adminMitraA = User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => $registrationA->mitra_id]);
        $adminTukA = User::factory()->withRole(UserRole::AdminTuk)->create(['tuk_id' => $registrationA->tuk_id]);

        $this->actingAs($adminMitraA)
            ->get(route('apl01.show', $registrationA->fresh()->apl01Form))
            ->assertOk();

        $this->actingAs($adminMitraA)->get(route('apl01.show', $formB))->assertForbidden();
        $this->actingAs($adminTukA)->get(route('apl01.show', $registrationA->fresh()->apl01Form))->assertOk();
        $this->actingAs($adminTukA)->get(route('apl01.show', $formB))->assertForbidden();

        $this->actingAs($adminMitraA)
            ->patch(route('apl01.status', $registrationA->fresh()->apl01Form), [
                'status' => FormStatus::Verified->value,
                'notes' => 'Coba verifikasi.',
            ])
            ->assertForbidden();
    }

    public function test_admin_index_filters_and_search_are_scoped(): void
    {
        [$ownerA, $registrationA, $requirementA] = $this->makeRegistration();
        $this->createForm($ownerA, $registrationA);
        $this->fillDraft($ownerA, $registrationA);
        $this->uploadDocument($ownerA, $registrationA, $requirementA);
        $this->submitForm($ownerA, $registrationA);

        [$ownerB, $registrationB, $requirementB] = $this->makeRegistration();
        $registrationB->applicant->update(['name' => 'Siti Aminah']);
        $registrationB->refresh()->load('applicant');
        $this->createForm($ownerB, $registrationB);
        $this->fillDraft($ownerB, $registrationB);
        $this->uploadDocument($ownerB, $registrationB, $requirementB);
        $this->submitForm($ownerB, $registrationB);

        $adminLsp = User::factory()->withRole(UserRole::AdminLsp)->create();
        $adminMitraA = User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => $registrationA->mitra_id]);

        $this->actingAs($adminLsp)
            ->get(route('apl01.index'))
            ->assertOk()
            ->assertSee($registrationA->fresh()->apl01Form->form_number)
            ->assertSee($registrationB->fresh()->apl01Form->form_number);

        $this->actingAs($adminLsp)
            ->get(route('apl01.index', ['search' => $registrationA->applicant->name]))
            ->assertOk()
            ->assertSee($registrationA->fresh()->apl01Form->form_number)
            ->assertDontSee($registrationB->fresh()->apl01Form->form_number);

        $this->actingAs($adminMitraA)
            ->get(route('apl01.index'))
            ->assertOk()
            ->assertSee($registrationA->fresh()->apl01Form->form_number)
            ->assertDontSee($registrationB->fresh()->apl01Form->form_number);
    }

    public function test_preview_and_pdf_are_available_with_authorization(): void
    {
        [$user, $registration, $requirement] = $this->makeRegistration();
        $this->createForm($user, $registration);
        $this->fillDraft($user, $registration);
        $this->uploadDocument($user, $registration, $requirement);
        $this->submitForm($user, $registration);

        $form = $registration->fresh()->apl01Form;
        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();
        [$otherUser] = $this->makeRegistration();

        $this->actingAs($user)
            ->get(route('apl01.my.preview', ['registration' => $registration]))
            ->assertOk()
            ->assertSee('FORMULIR PERMOHONAN SERTIFIKASI KOMPETENSI');

        $response = $this->actingAs($user)->get(route('apl01.my.pdf', ['registration' => $registration]));
        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());

        $this->actingAs($admin)->get(route('apl01.pdf', $form))->assertOk();
        $this->actingAs($otherUser)->get(route('apl01.my.pdf', ['registration' => $registration]))->assertForbidden();
    }

    public function test_permissions_for_each_role_follow_the_matrix(): void
    {
        [$user, $registration, $requirement] = $this->makeRegistration();
        $this->createForm($user, $registration);
        $this->fillDraft($user, $registration);
        $this->uploadDocument($user, $registration, $requirement);
        $this->submitForm($user, $registration);
        $form = $registration->fresh()->apl01Form;

        $asesor = User::factory()->withRole(UserRole::Asesor)->create();
        $direktur = User::factory()->withRole(UserRole::Direktur)->create();
        $adminMitra = User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => $registration->mitra_id]);
        $superadmin = User::factory()->withRole(UserRole::Superadmin)->create();

        $this->actingAs($asesor)
            ->patch(route('apl01.status', $form), ['status' => FormStatus::Verified->value, 'notes' => 'x'])
            ->assertForbidden();
        $this->actingAs($direktur)
            ->patch(route('apl01.status', $form), ['status' => FormStatus::Verified->value, 'notes' => 'x'])
            ->assertForbidden();
        $this->actingAs($adminMitra)->get(route('apl01.requirements.index'))->assertForbidden();
        $this->actingAs($asesor)->get(route('apl01.requirements.index'))->assertForbidden();

        $this->actingAs($superadmin)
            ->patch(route('apl01.status', $form), [
                'status' => FormStatus::Verified->value,
                'notes' => 'Diverifikasi Superadmin.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(FormStatus::Verified, $form->fresh()->status);
    }

    public function test_admin_can_manage_scheme_requirements_with_audit_trail(): void
    {
        $scheme = Scheme::factory()->create();
        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();

        $this->actingAs($admin)->get(route('apl01.requirements.index'))->assertOk();

        $this->actingAs($admin)->post(route('apl01.requirements.store'), [
            'scheme_id' => $scheme->id,
            'code' => 'surat_tugas',
            'name' => 'Surat Tugas',
            'description' => 'Surat tugas dari perusahaan.',
            'allowed_file_types' => 'pdf,jpg',
            'max_file_size' => 2048,
            'is_required' => '1',
            'is_active' => '1',
            'sequence_number' => 3,
        ])->assertRedirect(route('apl01.requirements.index', ['scheme_id' => $scheme->id]));

        $requirement = Apl01Requirement::query()->where('code', 'surat_tugas')->firstOrFail();
        $this->assertTrue($requirement->is_required);
        $this->assertDatabaseHas('audit_logs', ['action' => 'apl01.requirement_created', 'entity_id' => $requirement->id]);

        $this->actingAs($admin)->put(route('apl01.requirements.update', $requirement), [
            'scheme_id' => $scheme->id,
            'code' => 'surat_tugas',
            'name' => 'Surat Tugas Diperbarui',
            'description' => 'Deskripsi baru.',
            'allowed_file_types' => 'pdf',
            'max_file_size' => 1024,
            'is_required' => '1',
            'sequence_number' => 4,
        ])->assertSessionHasNoErrors();

        $this->assertSame('Surat Tugas Diperbarui', $requirement->fresh()->name);
        $this->assertFalse($requirement->fresh()->is_active);

        $this->actingAs($admin)->delete(route('apl01.requirements.destroy', $requirement))
            ->assertRedirect(route('apl01.requirements.index', ['scheme_id' => $scheme->id]));

        $this->assertDatabaseMissing('apl01_requirements', ['id' => $requirement->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'apl01.requirement_deleted']);
    }

    public function test_requirement_list_only_includes_active_requirements_for_the_registration_scheme(): void
    {
        [$user, $registration, $active] = $this->makeRegistration();
        $inactive = Apl01Requirement::factory()->create([
            'scheme_id' => $registration->scheme_id,
            'code' => 'nonaktif',
            'is_active' => false,
        ]);
        $otherScheme = Scheme::factory()->create();
        $otherRequirement = Apl01Requirement::factory()->create([
            'scheme_id' => $otherScheme->id,
            'code' => 'skema_lain',
        ]);

        $form = $this->createForm($user, $registration);

        $this->actingAs($user)
            ->get(route('apl01.my.edit', ['registration' => $registration]))
            ->assertOk()
            ->assertSee($active->name)
            ->assertDontSee($inactive->name)
            ->assertDontSee($otherRequirement->name);

        $this->assertSame($form->registration_id, $registration->id);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array{0: User, 1: Registration, 2: Apl01Requirement}
     */
    private function makeRegistration(array $overrides = []): array
    {
        $sequence = ++self::$applicantSequence;
        $nik = '32010101'.str_pad((string) $sequence, 8, '0', STR_PAD_LEFT);
        $email = "budi.{$sequence}@example.test";

        $user = User::factory()->withRole(UserRole::Asesi)->create();
        $applicant = Applicant::factory()->create([
            'user_id' => $user->id,
            'name' => 'Budi Santoso',
            'nik' => $nik,
            'email' => $email,
            'phone' => '081234567890',
            'birth_place' => 'Bandung',
            'birth_date' => '1995-05-05',
            'gender' => 'L',
            'address' => 'Jl. Merdeka No. 1',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'village' => 'Dago',
            'postal_code' => '40135',
            'education_level' => 'S1',
            'occupation' => 'Analis',
            'institution_name' => 'PT Contoh Jaya',
            'position' => 'Staf Analis',
        ]);

        $mitra = Mitra::factory()->create();
        $tuk = Tuk::factory()->create(['mitra_id' => $mitra->id]);
        $scheme = Scheme::factory()->create();

        $registration = Registration::factory()->create(array_merge([
            'applicant_id' => $applicant->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
            'scheme_id' => $scheme->id,
            'status' => RegistrationStatus::Verified,
        ], $overrides));

        $requirement = Apl01Requirement::factory()->create([
            'scheme_id' => $scheme->id,
            'code' => 'ktp',
            'name' => 'Kartu Tanda Penduduk',
            'is_required' => true,
            'is_active' => true,
            'allowed_file_types' => 'pdf,jpg,jpeg,png',
            'max_file_size' => 5120,
            'sequence_number' => 1,
        ]);

        return [$user, $registration, $requirement];
    }

    private function createForm(User $user, Registration $registration): Apl01Form
    {
        $this->actingAs($user)
            ->post(route('apl01.my.store', ['registration' => $registration]))
            ->assertRedirect();

        return $registration->fresh()->apl01Form;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function fillDraft(User $user, Registration $registration, array $overrides = []): void
    {
        $payload = array_replace_recursive([
            'personal' => $this->personal(),
            'employment' => $this->employment(),
            'purpose' => 'initial',
            'purpose_other' => null,
        ], $overrides);

        $this->actingAs($user)
            ->put(route('apl01.my.update', ['registration' => $registration]), $payload)
            ->assertSessionHasNoErrors();
    }

    private function submitForm(User $user, Registration $registration): void
    {
        $this->actingAs($user)
            ->post(route('apl01.my.submit', ['registration' => $registration]), ['agreement' => '1'])
            ->assertRedirect(route('apl01.my.show', ['registration' => $registration]));
    }

    private function uploadDocument(
        User $user,
        Registration $registration,
        Apl01Requirement $requirement,
        string $filename = 'ktp.pdf',
    ): void {
        $this->actingAs($user)->post(route('apl01.my.documents.store', ['registration' => $registration]), [
            'requirement_id' => $requirement->id,
            'document' => UploadedFile::fake()->create($filename, 100, 'application/pdf'),
        ])->assertSessionHasNoErrors();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function personal(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Budi Santoso',
            'nik' => '3201010101010001',
            'birth_place' => 'Bandung',
            'birth_date' => '1995-05-05',
            'gender' => 'L',
            'address' => 'Jl. Merdeka No. 1',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'village' => 'Dago',
            'postal_code' => '40135',
            'phone' => '081234567890',
            'email' => 'budi.asesi@example.test',
            'education_level' => 'S1',
            'education_institution' => 'Universitas Contoh',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function employment(array $overrides = []): array
    {
        return array_merge([
            'status' => 'employed',
            'company_name' => 'PT Contoh Jaya',
            'position' => 'Staf Analis',
            'company_address' => 'Jl. Industri No. 10, Bandung',
            'company_phone' => '0221234567',
            'company_email' => 'hrd@contoh.test',
            'business_field' => 'Teknologi Informasi',
            'years_worked' => 5,
        ], $overrides);
    }
}
