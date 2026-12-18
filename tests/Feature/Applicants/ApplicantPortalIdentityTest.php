<?php

namespace Tests\Feature\Applicants;

use App\Enums\ApplicantIdentityChangeStatus;
use App\Enums\ApplicantProfileStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Applicants\Models\ApplicantIdentityChangeHistory;
use App\Modules\Applicants\Models\ApplicantIdentityChangeRequest;
use App\Modules\Applicants\Support\ApplicantDataMapper;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Registration\Models\Registration;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplicantPortalIdentityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_asesi_can_view_portal_profile_and_admin_routes_are_forbidden(): void
    {
        [$user, $applicant] = $this->applicantUser();
        $other = Applicant::factory()->create(['name' => 'Asesi Lain']);

        $this->actingAs($user)
            ->get(route('applicant.profile.edit'))
            ->assertOk()
            ->assertSee('Profil Asesi')
            ->assertSee($applicant->applicant_number)
            ->assertSee($applicant->name)
            ->assertSee('Kontak dan Alamat')
            ->assertSee('Pendidikan dan Pekerjaan')
            ->assertSee('Perubahan Identitas')
            ->assertSee('Dokumen');

        // Tidak ada akses lintas data / IDOR melalui URL ID.
        $this->actingAs($user)->get(route('applicants.index'))->assertOk()
            ->assertSee($applicant->name)
            ->assertDontSee('Asesi Lain');
        $this->actingAs($user)->get(route('applicants.show', $other))->assertForbidden();
        $this->actingAs($user)->put(route('applicants.update', $other), $this->adminPayload($other))->assertForbidden();
        $this->assertSame('Asesi Lain', $other->fresh()->name);

        // Admin LSP tidak boleh memakai portal Asesi karena middleware role.
        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();
        $this->actingAs($admin)->get(route('applicant.profile.edit'))->assertForbidden();
    }

    public function test_asesi_updates_non_sensitive_profile_and_sensitive_fields_are_not_applied_directly(): void
    {
        [$user, $applicant] = $this->applicantUser([
            'name' => 'Nama Awal',
            'nik' => '3201010101010001',
            'city' => 'Garut',
            'profile_status' => ApplicantProfileStatus::Complete,
        ]);

        $this->actingAs($user)
            ->put(route('applicant.profile.update'), $this->portalPayload($applicant, [
                'city' => 'Bandung',
                'phone' => '081299998888',
                'whatsapp' => '081277776666',
                'program_study' => 'Sistem Informasi',
                'employment_status' => 'wirausaha',
            ]))
            ->assertRedirect(route('applicant.profile.edit'))
            ->assertSessionHasNoErrors();

        $fresh = $applicant->fresh();
        $this->assertSame('Bandung', $fresh->city);
        $this->assertSame('081299998888', $fresh->phone);
        $this->assertSame('081277776666', $fresh->whatsapp);
        $this->assertSame('Sistem Informasi', $fresh->program_study);
        $this->assertSame('wirausaha', $fresh->employment_status);
        $this->assertSame('Nama Awal', $fresh->name);
        $this->assertSame(0, $fresh->identityChangeRequests()->count());
        $this->assertSame('081299998888', $user->fresh()->phone);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'applicant.profile_updated',
            'entity_id' => $applicant->id,
        ]);

        // Mengirim field identitas berbeda melalui PUT profil tidak langsung mengubah data;
        // perubahan dibungkus sebagai permintaan identitas.
        $this->actingAs($user)
            ->put(route('applicant.profile.update'), $this->portalPayload($applicant, [
                'name' => 'Nama Diubah Lewat Profil',
                'city' => 'Sumedang',
                'reason' => 'Perbaikan nama sesuai KTP.',
            ]))
            ->assertRedirect(route('applicant.profile.edit'))
            ->assertSessionHasNoErrors();

        $fresh = $applicant->fresh();
        $this->assertSame('Nama Awal', $fresh->name);
        $this->assertSame('Sumedang', $fresh->city);
        $request = ApplicantIdentityChangeRequest::query()->where('applicant_id', $applicant->id)->firstOrFail();
        $this->assertSame(ApplicantIdentityChangeStatus::Pending, $request->status);
        $this->assertSame('Nama Diubah Lewat Profil', $request->new_values['name']);
        $this->assertStringContainsString('Perbaikan nama', (string) $request->reason);
        $log = AuditLog::query()->where('action', 'applicant.profile_updated')->latest('id')->firstOrFail();
        $this->assertStringNotContainsString('3201010101010001', json_encode($log->new_values));
    }

    public function test_asesi_submits_identity_change_request_and_duplicate_pending_is_blocked(): void
    {
        [$user, $applicant] = $this->applicantUser([
            'name' => 'Nama Awal',
            'nik' => '3201010101010001',
        ]);

        $payload = [
            'name' => 'Nama Baru Sesuai KTP',
            'nik' => '3201010101010002',
            'birth_place' => 'Bandung',
            'birth_date' => '1994-04-04',
            'gender' => 'L',
            'citizenship' => 'WNI',
            'religion' => 'Islam',
            'marital_status' => 'kawin',
            'reason' => 'Perubahan data sesuai dokumen resmi.',
        ];

        $this->actingAs($user)
            ->post(route('applicant.profile.identity.store'), $payload)
            ->assertRedirect(route('applicant.profile.edit'))
            ->assertSessionHasNoErrors();

        $this->assertSame('Nama Awal', $applicant->fresh()->name);
        $request = ApplicantIdentityChangeRequest::query()->firstOrFail();
        $this->assertSame(ApplicantIdentityChangeStatus::Pending, $request->status);
        $this->assertSame('Nama Baru Sesuai KTP', $request->new_values['name']);
        $this->assertDatabaseHas('applicant_identity_change_histories', [
            'applicant_id' => $applicant->id,
            'identity_change_request_id' => $request->id,
            'action' => 'requested',
        ]);
        $history = ApplicantIdentityChangeHistory::query()->firstOrFail();
        $this->assertSame('************0002', $history->new_values['nik']);
        $this->assertStringNotContainsString('3201010101010002', json_encode($history->new_values));
        $log = AuditLog::query()->where('action', 'applicant.identity_change_requested')->firstOrFail();
        $this->assertStringNotContainsString('3201010101010002', json_encode($log->new_values));

        // Permintaan kedua saat masih pending ditolak.
        $this->actingAs($user)
            ->post(route('applicant.profile.identity.store'), array_merge($payload, ['name' => 'Nama Lain']))
            ->assertSessionHasErrors('identity');

        $this->assertSame(1, ApplicantIdentityChangeRequest::query()->count());

        // NIK milik asesi lain ditolak validasi.
        Applicant::factory()->create(['nik' => '3201010101010003']);
        $this->actingAs($user)
            ->put(route('applicant.profile.update'), $this->portalPayload($applicant, [
                'nik' => '3201010101010003',
            ]))
            ->assertSessionHasErrors('nik');
    }

    public function test_admin_lsp_approves_identity_change_and_masks_audit_values(): void
    {
        [$user, $applicant] = $this->applicantUser([
            'name' => 'Nama Awal',
            'nik' => '3201010101010001',
            'profile_status' => ApplicantProfileStatus::Complete,
        ]);
        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();

        $this->actingAs($user)->post(route('applicant.profile.identity.store'), [
            'name' => 'Nama Disetujui',
            'nik' => '3201010101010009',
            'birth_place' => 'Garut',
            'birth_date' => '1995-05-05',
            'gender' => 'L',
            'citizenship' => 'WNI',
            'religion' => 'Islam',
            'marital_status' => 'belum_kawin',
            'reason' => 'Pembaruan data kependudukan.',
        ])->assertSessionHasNoErrors();

        $changeRequest = ApplicantIdentityChangeRequest::query()->firstOrFail();

        $this->actingAs($admin)
            ->post(route('applicants.identity-changes.update', [$applicant, $changeRequest]), [
                'decision' => 'approve',
                'notes' => 'Sesuai KTP.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $fresh = $applicant->fresh();
        $this->assertSame('Nama Disetujui', $fresh->name);
        $this->assertSame('3201010101010009', $fresh->nik);
        $this->assertSame('Nama Disetujui', $user->fresh()->name);
        $this->assertSame(ApplicantIdentityChangeStatus::Approved, $changeRequest->fresh()->status);
        $this->assertSame($admin->id, $changeRequest->fresh()->reviewed_by);
        $this->assertDatabaseHas('applicant_identity_change_histories', [
            'identity_change_request_id' => $changeRequest->id,
            'action' => 'approved',
        ]);

        $history = ApplicantIdentityChangeHistory::query()->where('action', 'approved')->firstOrFail();
        $this->assertSame('************0001', $history->old_values['nik']);
        $this->assertSame('************0009', $history->new_values['nik']);
        $log = AuditLog::query()->where('action', 'applicant.identity_change_approved')->firstOrFail();
        $this->assertStringNotContainsString('3201010101010009', json_encode($log->new_values));
        $this->assertStringNotContainsString('3201010101010001', json_encode($log->old_values));
    }

    public function test_approval_rejects_duplicate_nik_and_reject_requires_reason(): void
    {
        [$user, $applicant] = $this->applicantUser([
            'name' => 'Nama Awal',
            'nik' => '3201010101010001',
        ]);
        $other = Applicant::factory()->create(['nik' => '3201010101010002']);
        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();

        $pending = ApplicantIdentityChangeRequest::create([
            'applicant_id' => $applicant->id,
            'requested_by' => $user->id,
            'old_values' => ApplicantDataMapper::identityValues($applicant),
            'new_values' => array_merge(ApplicantDataMapper::identityValues($applicant), [
                'nik' => $other->nik,
                'name' => 'Nama Bentrok NIK',
            ]),
            'status' => ApplicantIdentityChangeStatus::Pending,
            'reason' => 'Uji NIK duplikat.',
        ]);

        $this->actingAs($admin)
            ->post(route('applicants.identity-changes.update', [$applicant, $pending]), [
                'decision' => 'approve',
            ])
            ->assertSessionHasErrors('identity');

        $this->assertSame('Nama Awal', $applicant->fresh()->name);
        $this->assertSame(ApplicantIdentityChangeStatus::Pending, $pending->fresh()->status);

        // Tolak wajib alasan.
        $this->actingAs($admin)
            ->post(route('applicants.identity-changes.update', [$applicant, $pending]), [
                'decision' => 'reject',
                'notes' => '',
            ])
            ->assertSessionHasErrors('notes');

        $this->actingAs($admin)
            ->post(route('applicants.identity-changes.update', [$applicant, $pending]), [
                'decision' => 'reject',
                'notes' => 'Berkas pendukung belum sesuai.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame('Nama Awal', $applicant->fresh()->name);
        $this->assertSame(ApplicantIdentityChangeStatus::Rejected, $pending->fresh()->status);
        $this->assertSame('Berkas pendukung belum sesuai.', $pending->fresh()->review_notes);
        $this->assertDatabaseHas('applicant_identity_change_histories', [
            'identity_change_request_id' => $pending->id,
            'action' => 'rejected',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'applicant.identity_change_rejected',
            'entity_id' => $applicant->id,
        ]);
    }

    public function test_only_admin_lsp_or_superadmin_can_review_identity_change_and_cross_applicant_is_rejected(): void
    {
        [$userA, $applicantA] = $this->applicantUser(['name' => 'Asesi A']);
        $applicantB = Applicant::factory()->create();
        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();
        $adminMitra = User::factory()->withRole(UserRole::AdminMitra)->create();
        $direktur = User::factory()->withRole(UserRole::Direktur)->create();
        $superadmin = User::factory()->withRole(UserRole::Superadmin)->create();

        $this->actingAs($userA)->post(route('applicant.profile.identity.store'), [
            'name' => 'Asesi A Baru',
            'nik' => $applicantA->nik,
            'birth_place' => $applicantA->birth_place,
            'birth_date' => $applicantA->birth_date->format('Y-m-d'),
            'gender' => $applicantA->gender,
            'citizenship' => 'WNI',
            'religion' => $applicantA->religion,
            'marital_status' => $applicantA->marital_status,
            'reason' => 'Uji otorisasi review.',
        ])->assertSessionHasNoErrors();

        $changeRequest = ApplicantIdentityChangeRequest::query()->firstOrFail();

        $this->actingAs($adminMitra)
            ->post(route('applicants.identity-changes.update', [$applicantA, $changeRequest]), ['decision' => 'approve'])
            ->assertForbidden();
        $this->actingAs($direktur)
            ->post(route('applicants.identity-changes.update', [$applicantA, $changeRequest]), ['decision' => 'approve'])
            ->assertForbidden();
        $this->actingAs($userA)
            ->post(route('applicants.identity-changes.update', [$applicantA, $changeRequest]), ['decision' => 'approve'])
            ->assertForbidden();

        // applicant pada URL harus cocok dengan pemilik permintaan.
        $this->actingAs($admin)
            ->post(route('applicants.identity-changes.update', [$applicantB, $changeRequest]), ['decision' => 'approve'])
            ->assertNotFound();

        $this->actingAs($superadmin)
            ->post(route('applicants.identity-changes.update', [$applicantA, $changeRequest]), ['decision' => 'approve'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->assertSame('Asesi A Baru', $applicantA->fresh()->name);
    }

    public function test_profile_and_identity_changes_do_not_alter_registration_or_certificate_snapshots(): void
    {
        [$user, $applicant] = $this->applicantUser([
            'name' => 'Nama Snapshot',
            'nik' => '3201010101010001',
            'profile_status' => ApplicantProfileStatus::Complete,
        ]);
        $registration = Registration::factory()->create(['applicant_id' => $applicant->id]);
        $certificate = Certificate::factory()->create([
            'registration_id' => $registration->id,
            'applicant_id' => $applicant->id,
            'scheme_id' => $registration->scheme_id,
        ]);

        $registrationBefore = Registration::query()->findOrFail($registration->id)->getAttributes();
        $certificateBefore = Certificate::query()->findOrFail($certificate->id)->getAttributes();

        $this->actingAs($user)
            ->put(route('applicant.profile.update'), $this->portalPayload($applicant, [
                'city' => 'Kota Baru',
                'education_level' => 'S1',
                'program_study' => 'Teknik Elektro',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame($registrationBefore, Registration::query()->findOrFail($registration->id)->getAttributes());
        $this->assertSame($certificateBefore, Certificate::query()->findOrFail($certificate->id)->getAttributes());

        // Perubahan identitas disetujui pun tidak menyentuh snapshot transaksi.
        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();
        $this->actingAs($user)->post(route('applicant.profile.identity.store'), [
            'name' => 'Nama Snapshot Diperbarui',
            'nik' => '3201010101010002',
            'birth_place' => $applicant->birth_place,
            'birth_date' => $applicant->birth_date->format('Y-m-d'),
            'gender' => 'L',
            'citizenship' => 'WNI',
            'religion' => $applicant->religion,
            'marital_status' => $applicant->marital_status,
            'reason' => 'Perubahan data identitas.',
        ])->assertSessionHasNoErrors();

        $changeRequest = ApplicantIdentityChangeRequest::query()->latest('id')->firstOrFail();
        $this->actingAs($admin)
            ->post(route('applicants.identity-changes.update', [$applicant, $changeRequest]), ['decision' => 'approve'])
            ->assertSessionHasNoErrors();

        $this->assertSame('Nama Snapshot Diperbarui', $applicant->fresh()->name);
        $this->assertSame($registrationBefore, Registration::query()->findOrFail($registration->id)->getAttributes());
        $this->assertSame($certificateBefore, Certificate::query()->findOrFail($certificate->id)->getAttributes());
        $this->assertSame($registration->id, $certificate->fresh()->registration_id);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{0: User, 1: Applicant}
     */
    private function applicantUser(array $attributes = []): array
    {
        $user = User::factory()->withRole(UserRole::Asesi)->create();
        $applicant = Applicant::factory()->create(array_merge([
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
        ], $attributes));

        return [$user, $applicant];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function portalPayload(Applicant $applicant, array $overrides = []): array
    {
        return array_merge([
            'email' => $applicant->email,
            'phone' => $applicant->phone ?? '081234567890',
            'whatsapp' => $applicant->whatsapp,
            'address' => $applicant->address,
            'province' => $applicant->province,
            'city' => $applicant->city,
            'district' => $applicant->district,
            'village' => $applicant->village,
            'postal_code' => $applicant->postal_code,
            'education_level' => $applicant->education_level,
            'program_study' => $applicant->program_study,
            'graduation_year' => $applicant->graduation_year,
            'diploma_number' => $applicant->diploma_number,
            'occupation' => $applicant->occupation,
            'employment_status' => $applicant->employment_status,
            'employment_field' => $applicant->employment_field,
            'institution_name' => $applicant->institution_name,
            'company_address' => $applicant->company_address,
            'position' => $applicant->position,
            'work_experience' => $applicant->work_experience,
            'notes' => $applicant->notes,
        ], $overrides);
    }

    /**
     * @return array<string, mixed>
     */
    private function adminPayload(Applicant $applicant): array
    {
        return [
            'name' => 'Diubah Dari Luar',
            'nik' => $applicant->nik,
            'email' => $applicant->email,
            'phone' => $applicant->phone,
            'gender' => $applicant->gender,
            'birth_place' => $applicant->birth_place,
            'birth_date' => $applicant->birth_date?->format('Y-m-d'),
            'citizenship' => 'WNI',
            'address' => $applicant->address,
            'province' => $applicant->province,
            'city' => $applicant->city,
            'district' => $applicant->district,
            'village' => $applicant->village,
            'education_level' => $applicant->education_level,
        ];
    }
}
