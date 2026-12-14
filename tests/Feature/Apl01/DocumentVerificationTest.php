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
use App\Modules\Registration\Models\Registration;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentVerificationTest extends TestCase
{
    use RefreshDatabase;

    private static int $applicantSequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
        Storage::fake('local');
    }

    public function test_admin_can_mark_current_document_valid(): void
    {
        [$asis, $registration, $form] = $this->submittedForm();
        $document = $this->currentDocument($form);
        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();

        $this->actingAs($admin)
            ->patch(route('apl01.documents.verify', [$form, $document->id]), [
                'status' => DocumentStatus::Valid->value,
                'notes' => 'Sesuai dengan data pendaftaran.',
            ])
            ->assertRedirect(route('apl01.show', $form))
            ->assertSessionHasNoErrors();

        $this->assertSame(DocumentStatus::Valid, $document->fresh()->status);
        $this->assertDatabaseHas('document_verifications', [
            'apl01_document_id' => $document->id,
            'verified_by' => $admin->id,
            'status' => DocumentStatus::Valid->value,
            'notes' => 'Sesuai dengan data pendaftaran.',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'apl01.document_verified',
            'entity_id' => $document->id,
        ]);
        $this->assertSame(FormStatus::Submitted, $form->fresh()->status);
        $this->assertDatabaseMissing('notifications', ['user_id' => $asis->id, 'type' => 'apl01.document_valid']);
    }

    public function test_notes_are_required_for_invalid_or_needs_revision_status(): void
    {
        [, , $form] = $this->submittedForm();
        $document = $this->currentDocument($form);
        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();

        foreach ([DocumentStatus::Invalid, DocumentStatus::NeedsRevision] as $status) {
            $this->actingAs($admin)
                ->patch(route('apl01.documents.verify', [$form, $document->id]), [
                    'status' => $status->value,
                ])
                ->assertSessionHasErrors('notes');
        }

        $this->assertSame(DocumentStatus::Pending, $document->fresh()->status);
        $this->assertDatabaseCount('document_verifications', 0);
    }

    public function test_invalid_document_automatically_requests_revision_and_notifies_asesi(): void
    {
        [$asis, $registration, $form] = $this->submittedForm();
        $document = $this->currentDocument($form);
        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();

        $this->actingAs($admin)
            ->patch(route('apl01.documents.verify', [$form, $document->id]), [
                'status' => DocumentStatus::Invalid->value,
                'notes' => 'Scan KTP buram dan tidak terbaca.',
            ])
            ->assertRedirect(route('apl01.show', $form))
            ->assertSessionHasNoErrors();

        $form->refresh();

        $this->assertSame(FormStatus::Revision, $form->status);
        $this->assertSame($admin->id, $form->reviewed_by);
        $this->assertStringContainsString('Scan KTP buram dan tidak terbaca.', (string) $form->review_notes);
        $this->assertSame(DocumentStatus::Invalid, $document->fresh()->status);

        $this->assertDatabaseHas('apl01_verifications', [
            'apl01_form_id' => $form->id,
            'verification_status' => FormStatus::Revision->value,
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $asis->id,
            'type' => 'apl01.revision',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $asis->id,
            'type' => 'apl01.document_invalid',
            'notifiable_id' => $document->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'apl01.status_changed',
            'entity_id' => $form->id,
        ]);

        $this->actingAs($asis)
            ->get(route('apl01.my.show', ['registration' => $registration]))
            ->assertOk()
            ->assertSee('Scan KTP buram dan tidak terbaca.')
            ->assertSee(DocumentStatus::Invalid->label());
    }

    public function test_verification_is_rejected_when_form_is_still_draft(): void
    {
        [$user, $registration, $requirement] = $this->makeRegistration();
        $form = $this->createForm($user, $registration);
        $this->uploadDocument($user, $registration, $requirement);
        $document = $this->currentDocument($form);
        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();

        $this->actingAs($admin)
            ->patch(route('apl01.documents.verify', [$form, $document->id]), [
                'status' => DocumentStatus::Valid->value,
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame(DocumentStatus::Pending, $document->fresh()->status);
        $this->assertDatabaseCount('document_verifications', 0);
    }

    public function test_marking_document_valid_after_revision_does_not_change_revision_status(): void
    {
        [, , $form] = $this->submittedForm();
        $document = $this->currentDocument($form);
        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();

        $form->forceFill(['status' => FormStatus::Revision, 'review_notes' => 'Perbaiki dokumen.'])->save();

        $this->actingAs($admin)
            ->patch(route('apl01.documents.verify', [$form, $document->id]), [
                'status' => DocumentStatus::Valid->value,
                'notes' => 'Dokumen pengganti sudah sesuai.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(FormStatus::Revision, $form->fresh()->status);
        $this->assertSame(DocumentStatus::Valid, $document->fresh()->status);
    }

    public function test_asesi_can_reupload_after_document_revision_and_version_is_incremented(): void
    {
        [$asis, $registration, $form] = $this->submittedForm();
        $document = $this->currentDocument($form);
        $requirement = $document->requirement;
        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();

        $this->actingAs($admin)
            ->patch(route('apl01.documents.verify', [$form, $document->id]), [
                'status' => DocumentStatus::NeedsRevision->value,
                'notes' => 'Mohon unggah ulang dengan resolusi lebih baik.',
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($asis)
            ->post(route('apl01.my.documents.store', ['registration' => $registration]), [
                'requirement_id' => $requirement->id,
                'document' => UploadedFile::fake()->create('ktp-baru.pdf', 120, 'application/pdf'),
            ])
            ->assertSessionHasNoErrors();

        $documents = Apl01Document::query()
            ->where('apl01_requirement_id', $requirement->id)
            ->orderBy('version')
            ->get();

        $this->assertCount(2, $documents);
        $this->assertSame(1, $documents[0]->version);
        $this->assertFalse($documents[0]->is_current);
        $this->assertSame(DocumentStatus::NeedsRevision, $documents[0]->status);
        $this->assertSame(2, $documents[1]->version);
        $this->assertTrue($documents[1]->is_current);
        $this->assertSame(DocumentStatus::Pending, $documents[1]->status);
        $this->assertSame('ktp-baru.pdf', $documents[1]->original_name);
    }

    public function test_document_from_another_form_cannot_be_verified(): void
    {
        [, , $formA] = $this->submittedForm();
        [$otherUser, $otherRegistration, $otherRequirement] = $this->makeRegistration();
        $this->createForm($otherUser, $otherRegistration);
        $this->fillDraft($otherUser, $otherRegistration);
        $this->uploadDocument($otherUser, $otherRegistration, $otherRequirement);
        $this->submitForm($otherUser, $otherRegistration);
        $otherDocument = $this->currentDocument($otherRegistration->fresh()->apl01Form);

        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();

        $this->actingAs($admin)
            ->patch(route('apl01.documents.verify', [$formA, $otherDocument->id]), [
                'status' => DocumentStatus::Valid->value,
            ])
            ->assertNotFound();
    }

    public function test_document_verification_requires_correct_role_and_scope(): void
    {
        [, $registration, $form] = $this->submittedForm();
        $document = $this->currentDocument($form);

        $asesi = User::factory()->withRole(UserRole::Asesi)->create();
        $adminMitra = User::factory()->withRole(UserRole::AdminMitra)->create([
            'mitra_id' => $registration->mitra_id,
        ]);

        $this->actingAs($asesi)
            ->patch(route('apl01.documents.verify', [$form, $document->id]), [
                'status' => DocumentStatus::Valid->value,
            ])
            ->assertForbidden();

        $this->actingAs($adminMitra)
            ->patch(route('apl01.documents.verify', [$form, $document->id]), [
                'status' => DocumentStatus::Valid->value,
            ])
            ->assertForbidden();

        $this->assertSame(DocumentStatus::Pending, $document->fresh()->status);
    }

    public function test_admin_show_page_renders_document_verification_controls_and_history(): void
    {
        [, , $form] = $this->submittedForm();
        $document = $this->currentDocument($form);
        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();

        $this->actingAs($admin)
            ->patch(route('apl01.documents.verify', [$form, $document->id]), [
                'status' => DocumentStatus::Valid->value,
                'notes' => 'Dokumen asli telah dicocokkan.',
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->get(route('apl01.show', $form))
            ->assertOk()
            ->assertSee('Verifikasi Dokumen')
            ->assertSee('Simpan Verifikasi Dokumen')
            ->assertSee('Dokumen asli telah dicocokkan.');
    }

    private function currentDocument(Apl01Form $form): Apl01Document
    {
        return $form->currentDocuments()->with('requirement')->firstOrFail();
    }

    /**
     * @return array{0: User, 1: Registration, 2: Apl01Form}
     */
    private function submittedForm(): array
    {
        [$user, $registration, $requirement] = $this->makeRegistration();
        $form = $this->createForm($user, $registration);
        $this->fillDraft($user, $registration);
        $this->uploadDocument($user, $registration, $requirement);
        $this->submitForm($user, $registration);

        return [$user, $registration, $form->fresh()];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array{0: User, 1: Registration, 2: Apl01Requirement}
     */
    private function makeRegistration(array $overrides = []): array
    {
        $sequence = ++self::$applicantSequence;
        $nik = '32010202'.str_pad((string) $sequence, 8, '0', STR_PAD_LEFT);
        $email = "verifikasi.{$sequence}@example.test";

        $user = User::factory()->withRole(UserRole::Asesi)->create();
        $applicant = Applicant::factory()->create([
            'user_id' => $user->id,
            'name' => 'Siti Aminah',
            'nik' => $nik,
            'email' => $email,
            'phone' => '081234567891',
            'birth_place' => 'Bandung',
            'birth_date' => '1994-04-04',
            'gender' => 'P',
            'address' => 'Jl. Merdeka No. 2',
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

    private function fillDraft(User $user, Registration $registration): void
    {
        $this->actingAs($user)
            ->put(route('apl01.my.update', ['registration' => $registration]), [
                'personal' => [
                    'name' => 'Siti Aminah',
                    'nik' => '3201020202020002',
                    'birth_place' => 'Bandung',
                    'birth_date' => '1994-04-04',
                    'gender' => 'P',
                    'address' => 'Jl. Merdeka No. 2',
                    'province' => 'Jawa Barat',
                    'city' => 'Bandung',
                    'district' => 'Coblong',
                    'village' => 'Dago',
                    'postal_code' => '40135',
                    'phone' => '081234567891',
                    'email' => 'siti.aminah@example.test',
                    'education_level' => 'S1',
                    'education_institution' => 'Universitas Contoh',
                ],
                'employment' => [
                    'status' => 'employed',
                    'company_name' => 'PT Contoh Jaya',
                    'position' => 'Staf Analis',
                    'company_address' => 'Jl. Industri No. 10, Bandung',
                    'company_phone' => '0221234567',
                    'company_email' => 'hrd@contoh.test',
                    'business_field' => 'Teknologi Informasi',
                    'years_worked' => 5,
                ],
                'purpose' => 'initial',
            ])
            ->assertSessionHasNoErrors();
    }

    private function uploadDocument(
        User $user,
        Registration $registration,
        Apl01Requirement $requirement,
    ): void {
        $this->actingAs($user)->post(route('apl01.my.documents.store', ['registration' => $registration]), [
            'requirement_id' => $requirement->id,
            'document' => UploadedFile::fake()->create('ktp.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors();
    }

    private function submitForm(User $user, Registration $registration): void
    {
        $this->actingAs($user)
            ->post(route('apl01.my.submit', ['registration' => $registration]), ['agreement' => '1'])
            ->assertRedirect(route('apl01.my.show', ['registration' => $registration]));
    }
}
