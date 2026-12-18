<?php

namespace Tests\Feature\Applicants;

use App\Enums\ApplicantProfileStatus;
use App\Enums\EntityStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Applicants\Models\ApplicantIdentityChangeHistory;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Registration\Models\Registration;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Models\Assessor;
use Database\Seeders\RbacSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

class ApplicantManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_admin_lsp_can_view_list_and_detail_with_required_columns_and_tabs(): void
    {
        $admin = $this->user(UserRole::AdminLsp);
        $first = Applicant::factory()->create([
            'name' => 'Asesi Satu Lengkap',
            'profile_status' => ApplicantProfileStatus::Complete,
            'employment_status' => 'bekerja',
        ]);
        Applicant::factory()->create([
            'name' => 'Asesi Dua Revisi',
            'profile_status' => ApplicantProfileStatus::NeedsRevision,
            'education_level' => 'S1',
            'employment_status' => 'pelajar_mahasiswa',
            'profile_revision_notes' => 'Perbaiki alamat.',
        ]);

        $this->actingAs($admin)
            ->get(route('applicants.index'))
            ->assertOk()
            ->assertSee('Master Asesi')
            ->assertSee($first->applicant_number)
            ->assertSee($first->maskedNik())
            ->assertDontSee($first->nik)
            ->assertSee('Asesi Satu Lengkap')
            ->assertSee('Asesi Dua Revisi')
            ->assertSee('Pendidikan');

        $this->actingAs($admin)
            ->get(route('applicants.index', ['profile_status' => 'needs_revision']))
            ->assertOk()
            ->assertSee('Asesi Dua Revisi')
            ->assertDontSee('Asesi Satu Lengkap');

        $this->actingAs($admin)
            ->get(route('applicants.index', ['education_level' => 'S1', 'employment_status' => 'pelajar_mahasiswa']))
            ->assertOk()
            ->assertSee('Asesi Dua Revisi')
            ->assertDontSee('Asesi Satu Lengkap');

        $response = $this->actingAs($admin)->get(route('applicants.show', $first));

        $response->assertOk()
            ->assertSee('Profil & Identitas')
            ->assertSee('Kontak & Alamat')
            ->assertSee('Pendidikan & Pekerjaan')
            ->assertSee('Akun Tertaut')
            ->assertSee('Verifikasi Profil')
            ->assertSee('Perubahan Identitas')
            ->assertSee('Riwayat Identitas')
            ->assertSee('Dokumen')
            ->assertSee('Riwayat Sertifikasi')
            ->assertSee('Audit Log')
            ->assertSee('Linimasa');
    }

    public function test_applicant_number_is_generated_unique_configurable_and_distinct_from_registration(): void
    {
        $year = now()->format('Y');
        $first = Applicant::factory()->create();
        $second = Applicant::factory()->create();

        $this->assertSame('ASE-KMS-'.$year.'-000001', $first->applicant_number);
        $this->assertSame('ASE-KMS-'.$year.'-000002', $second->applicant_number);
        $this->assertNotSame($first->applicant_number, $second->applicant_number);

        $registration = Registration::factory()->create(['applicant_id' => $first->id]);
        $this->assertNotSame($first->applicant_number, $registration->registration_number);

        config()->set('sim_serti.applicant_number', [
            'format' => 'PESERTA-{org}-{year}-{sequence}',
            'prefix' => 'PESERTA',
            'organization_code' => 'LSP',
            'sequence_length' => 4,
        ]);

        $custom = Applicant::factory()->create();
        $this->assertSame('PESERTA-LSP-'.$year.'-0001', $custom->applicant_number);
    }

    public function test_applicant_number_is_unique_in_database_and_immutable_once_used(): void
    {
        $first = Applicant::factory()->create();
        $second = Applicant::factory()->create();

        $duplicateRejected = false;
        try {
            DB::transaction(function () use ($first): void {
                Applicant::factory()->create(['applicant_number' => $first->applicant_number]);
            });
        } catch (QueryException) {
            $duplicateRejected = true;
        }
        $this->assertTrue($duplicateRejected, 'Nomor asesi duplikat seharusnya ditolak constraint unik.');

        // Belum dipakai transaksi sertifikasi: masih boleh dikoreksi.
        $second->forceFill(['applicant_number' => 'ASE-KMS-'.now()->format('Y').'-999999'])->save();
        $this->assertSame('ASE-KMS-'.now()->format('Y').'-999999', $second->fresh()->applicant_number);

        // Sudah dipakai pendaftaran: nomor tidak boleh diubah.
        Registration::factory()->create(['applicant_id' => $first->id]);

        try {
            $first->forceFill(['applicant_number' => 'ASE-KMS-'.now()->format('Y').'-888888'])->save();
            $this->fail('Nomor asesi yang sudah dipakai transaksi harus tidak dapat diubah.');
        } catch (LogicException) {
            $this->assertSame('ASE-KMS-'.now()->format('Y').'-000001', $first->fresh()->applicant_number);
        }
    }

    public function test_admin_lsp_can_create_profile_without_account_with_account_and_link_existing_account(): void
    {
        $admin = $this->user(UserRole::AdminLsp);

        $this->actingAs($admin)
            ->post(route('applicants.store'), $this->payload('without_account'))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $withoutAccount = Applicant::query()->where('nik', '3201010101010001')->firstOrFail();
        $this->assertNull($withoutAccount->user_id);
        $this->assertSame('ASE-KMS-'.now()->format('Y').'-000001', $withoutAccount->applicant_number);
        $this->assertSame('WNI', $withoutAccount->citizenship);
        $this->assertSame(ApplicantProfileStatus::Complete, $withoutAccount->profile_status);
        $this->assertSame('bekerja', $withoutAccount->employment_status);
        $this->assertSame('S1', $withoutAccount->education_level);
        $this->assertSame('Teknik Informatika', $withoutAccount->program_study);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'applicant.created',
            'entity_id' => $withoutAccount->id,
        ]);

        $this->actingAs($admin)
            ->post(route('applicants.store'), $this->payload('with_account', [
                'nik' => '3201010101010002',
                'email' => 'akun.baru@example.test',
                'username' => 'akun_asesi_baru',
                'password' => 'Rahasia2026Uji',
                'password_confirmation' => 'Rahasia2026Uji',
            ]))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $user = User::query()->where('email', 'akun.baru@example.test')->firstOrFail();
        $this->assertTrue($user->hasRole(UserRole::Asesi->value));
        $this->assertSame($user->id, Applicant::query()->where('nik', '3201010101010002')->value('user_id'));

        $existing = User::factory()->create(['email' => 'tertaut@example.test']);

        $this->actingAs($admin)
            ->post(route('applicants.store'), $this->payload('link_account', [
                'nik' => '3201010101010003',
                'email' => 'profil.tertaut@example.test',
                'user_id' => $existing->id,
            ]))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $linked = Applicant::query()->where('nik', '3201010101010003')->firstOrFail();
        $this->assertSame($existing->id, $linked->user_id);
        $this->assertSame('Asesi Uji Lengkap', $linked->name);
        $this->assertSame('profil.tertaut@example.test', $linked->email);
        $this->assertSame('tertaut@example.test', $existing->fresh()->email);
    }

    public function test_create_validates_nik_email_phone_and_duplicate_account_links(): void
    {
        $admin = $this->user(UserRole::AdminLsp);
        Applicant::factory()->create(['nik' => '3201010101010001', 'email' => 'duplikat@example.test']);
        $linkedUser = User::factory()->create();
        Applicant::factory()->create(['user_id' => $linkedUser->id]);

        $invalid = $this->payload('without_account', [
            'nik' => '12345',
            'email' => 'bukan-email',
            'phone' => 'abc',
            'postal_code' => '123',
            'birth_date' => now()->addDay()->toDateString(),
        ]);

        $this->actingAs($admin)
            ->post(route('applicants.store'), $invalid)
            ->assertSessionHasErrors(['nik', 'email', 'phone', 'postal_code', 'birth_date']);

        $this->actingAs($admin)
            ->post(route('applicants.store'), $this->payload('without_account', [
                'nik' => '3201010101010001',
                'email' => 'duplikat@example.test',
            ]))
            ->assertSessionHasErrors(['nik', 'email']);

        $this->actingAs($admin)
            ->post(route('applicants.store'), $this->payload('link_account', [
                'user_id' => $linkedUser->id,
                'nik' => '3201010101010009',
                'email' => 'lain@example.test',
            ]))
            ->assertSessionHasErrors(['user_id']);

        $this->assertSame(2, Applicant::query()->count());
    }

    public function test_data_scope_limits_admin_mitra_admin_tuk_asesor_asesi_and_direktur(): void
    {
        $mitraA = Mitra::factory()->create();
        $mitraB = Mitra::factory()->create();
        $tukA = Tuk::factory()->create(['mitra_id' => $mitraA->id]);
        $tukB = Tuk::factory()->create(['mitra_id' => $mitraB->id]);
        $scheme = Scheme::factory()->create();

        $applicantA = Applicant::factory()->create(['name' => 'Asesi Mitra A']);
        $applicantB = Applicant::factory()->create(['name' => 'Asesi Mitra B']);
        $registrationA = Registration::factory()->create([
            'applicant_id' => $applicantA->id,
            'mitra_id' => $mitraA->id,
            'tuk_id' => $tukA->id,
            'scheme_id' => $scheme->id,
        ]);
        Registration::factory()->create([
            'applicant_id' => $applicantB->id,
            'mitra_id' => $mitraB->id,
            'tuk_id' => $tukB->id,
            'scheme_id' => $scheme->id,
        ]);

        $adminMitra = $this->user(UserRole::AdminMitra, ['mitra_id' => $mitraA->id]);
        $this->actingAs($adminMitra)
            ->get(route('applicants.index'))
            ->assertOk()
            ->assertSee('Asesi Mitra A')
            ->assertDontSee('Asesi Mitra B');
        $this->actingAs($adminMitra)->get(route('applicants.show', $applicantA))->assertOk();
        $this->actingAs($adminMitra)->get(route('applicants.show', $applicantB))->assertForbidden();

        $adminTuk = $this->user(UserRole::AdminTuk, ['tuk_id' => $tukA->id]);
        $this->actingAs($adminTuk)
            ->get(route('applicants.index'))
            ->assertOk()
            ->assertSee('Asesi Mitra A')
            ->assertDontSee('Asesi Mitra B');
        $this->actingAs($adminTuk)->get(route('applicants.show', $applicantB))->assertForbidden();

        $assessorUser = $this->user(UserRole::Asesor);
        $assessor = Assessor::factory()->create(['user_id' => $assessorUser->id]);
        Assessment::factory()->create([
            'registration_id' => $registrationA->id,
            'assessor_id' => $assessor->id,
        ]);

        $this->actingAs($assessorUser)
            ->get(route('applicants.index'))
            ->assertOk()
            ->assertSee('Asesi Mitra A')
            ->assertDontSee('Asesi Mitra B');
        $this->actingAs($assessorUser)->get(route('applicants.show', $applicantB))->assertForbidden();

        $asesiA = $this->user(UserRole::Asesi);
        $applicantA->forceFill(['user_id' => $asesiA->id])->save();
        $this->actingAs($asesiA)->get(route('applicants.index'))->assertOk()->assertSee('Asesi Mitra A')->assertDontSee('Asesi Mitra B');
        $this->actingAs($asesiA)->get(route('applicants.show', $applicantB))->assertForbidden();

        $direktur = $this->user(UserRole::Direktur);
        $this->actingAs($direktur)
            ->get(route('applicants.index'))
            ->assertOk()
            ->assertSee('Asesi Mitra A')
            ->assertSee('Asesi Mitra B');
        $this->actingAs($direktur)->get(route('applicants.show', $applicantA))->assertOk();
    }

    public function test_sensitive_and_authorized_operations_enforce_permissions_and_scope(): void
    {
        $mitraA = Mitra::factory()->create();
        $mitraB = Mitra::factory()->create();
        $applicant = Applicant::factory()->create([
            'name' => 'Nama Awal',
            'nik' => '3201010101010001',
            'birth_place' => 'Garut',
            'birth_date' => '1995-05-05',
            'gender' => 'L',
            'citizenship' => 'WNI',
            'religion' => 'Islam',
            'marital_status' => 'belum_kawin',
            'profile_status' => ApplicantProfileStatus::Complete,
        ]);
        Registration::factory()->create(['applicant_id' => $applicant->id, 'mitra_id' => $mitraA->id]);

        $adminMitra = $this->user(UserRole::AdminMitra, ['mitra_id' => $mitraA->id]);
        $adminLsp = $this->user(UserRole::AdminLsp);
        $direktur = $this->user(UserRole::Direktur);
        $asesi = $this->user(UserRole::Asesi);

        // Tanpa applicants.create / import / update_identity.
        $this->actingAs($direktur)->get(route('applicants.create'))->assertForbidden();
        $this->actingAs($adminMitra)->get(route('applicants.import.index'))->assertForbidden();
        $this->actingAs($adminLsp)->post(route('applicants.verify', $applicant))->assertRedirect();

        // Admin Mitra boleh update non-sensitif dalam scope, tetapi tidak identitas.
        $this->actingAs($adminMitra)
            ->put(route('applicants.update', $applicant), $this->payload('without_account', [
                'name' => 'Nama Diubah Mitra',
                'nik' => $applicant->nik,
                'email' => $applicant->email,
                'city' => 'Bandung',
            ]))
            ->assertForbidden();
        $this->assertSame('Nama Awal', $applicant->fresh()->name);

        $this->actingAs($adminMitra)
            ->put(route('applicants.update', $applicant), $this->payload('without_account', [
                'name' => 'Nama Awal',
                'nik' => $applicant->nik,
                'email' => $applicant->email,
                'city' => 'Bandung',
            ]))
            ->assertRedirect(route('applicants.show', $applicant));
        $this->assertSame('Bandung', $applicant->fresh()->city);

        // Admin LSP memiliki applicants.update_identity: perubahan identitas tercatat dan NIK disamarkan.
        $this->actingAs($adminLsp)
            ->put(route('applicants.update', $applicant), $this->payload('without_account', [
                'name' => 'Nama Baru Admin',
                'nik' => '3201010101010099',
                'email' => $applicant->email,
                'city' => 'Bandung',
            ]))
            ->assertRedirect(route('applicants.show', $applicant));

        $fresh = $applicant->fresh();
        $this->assertSame('Nama Baru Admin', $fresh->name);
        $this->assertSame('3201010101010099', $fresh->nik);
        $this->assertDatabaseHas('applicant_identity_change_histories', [
            'applicant_id' => $applicant->id,
            'action' => 'direct_update',
        ]);
        $history = ApplicantIdentityChangeHistory::query()->where('action', 'direct_update')->firstOrFail();
        $this->assertSame('************0099', $history->new_values['nik']);
        $this->assertStringNotContainsString('3201010101010099', json_encode($history->new_values));
        $log = AuditLog::query()->where('action', 'applicant.identity_updated')->latest('id')->firstOrFail();
        $this->assertStringNotContainsString('3201010101010099', json_encode($log->new_values));
        $this->assertStringNotContainsString('3201010101010001', json_encode($log->old_values));

        // Admin TUK dan Asesi tidak boleh membuat data asesi.
        $adminTuk = $this->user(UserRole::AdminTuk, ['tuk_id' => Tuk::factory()->create(['mitra_id' => $mitraB->id])->id]);
        $this->actingAs($adminTuk)
            ->post(route('applicants.store'), $this->payload('without_account', [
                'nik' => '3201010101010077',
                'email' => 'tuk@example.test',
            ]))
            ->assertForbidden();
        $this->actingAs($asesi)
            ->post(route('applicants.store'), $this->payload('without_account', [
                'nik' => '3201010101010078',
                'email' => 'asesi.create@example.test',
            ]))
            ->assertForbidden();
    }

    public function test_verify_reject_revision_and_toggle_active_transitions_and_audits(): void
    {
        $admin = $this->user(UserRole::AdminLsp);
        $applicant = Applicant::factory()->create([
            'profile_status' => ApplicantProfileStatus::Complete,
        ]);

        $this->actingAs($admin)
            ->post(route('applicants.verify', $applicant))
            ->assertRedirect();

        $applicant->refresh();
        $this->assertSame(ApplicantProfileStatus::Verified, $applicant->profile_status);
        $this->assertNotNull($applicant->profile_verified_at);
        $this->assertSame($admin->id, $applicant->profile_verified_by);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'applicant.verified',
            'entity_id' => $applicant->id,
        ]);

        $this->actingAs($admin)
            ->post(route('applicants.reject-revision', $applicant), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->actingAs($admin)
            ->post(route('applicants.reject-revision', $applicant), ['reason' => 'Foto kurang jelas.'])
            ->assertRedirect();

        $applicant->refresh();
        $this->assertSame(ApplicantProfileStatus::NeedsRevision, $applicant->profile_status);
        $this->assertSame('Foto kurang jelas.', $applicant->profile_revision_notes);
        $this->assertNull($applicant->profile_verified_at);

        $this->actingAs($admin)
            ->post(route('applicants.toggle-active', $applicant))
            ->assertRedirect();

        $applicant->refresh();
        $this->assertFalse($applicant->is_active);
        $this->assertSame(ApplicantProfileStatus::Inactive, $applicant->profile_status);
        $this->assertSame(EntityStatus::Inactive, $applicant->status);

        $this->actingAs($admin)
            ->post(route('applicants.toggle-active', $applicant))
            ->assertRedirect();
        $this->assertTrue($applicant->fresh()->is_active);
        $this->assertNotSame(ApplicantProfileStatus::Inactive, $applicant->fresh()->profile_status);

        // Profil belum lengkap tidak dapat diverifikasi.
        $incomplete = Applicant::factory()->create([
            'address' => null,
            'profile_status' => ApplicantProfileStatus::Incomplete,
        ]);

        $this->actingAs($admin)
            ->post(route('applicants.verify', $incomplete))
            ->assertSessionHasErrors('profile');
        $this->assertSame(ApplicantProfileStatus::Incomplete, $incomplete->fresh()->profile_status);
    }

    public function test_profile_edit_form_and_verification_tab_render_for_admin(): void
    {
        $admin = $this->user(UserRole::AdminLsp);
        $applicant = Applicant::factory()->create([
            'profile_status' => ApplicantProfileStatus::Complete,
        ]);

        $this->actingAs($admin)
            ->get(route('applicants.edit', $applicant))
            ->assertOk()
            ->assertSee('Edit Data Asesi')
            ->assertSee('Nomor WhatsApp')
            ->assertSee('Program Studi')
            ->assertSee('Status Pekerjaan')
            ->assertSee('Pengalaman Kerja');

        $this->actingAs($admin)
            ->get(route('applicants.show', ['applicant' => $applicant, 'tab' => 'verifikasi']))
            ->assertOk()
            ->assertSee('Verifikasi Profil');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(string $mode, array $overrides = []): array
    {
        return array_merge([
            'account_mode' => $mode,
            'name' => 'Asesi Uji Lengkap',
            'nik' => '3201010101010001',
            'email' => 'asesi.uji@example.test',
            'phone' => '081234567890',
            'whatsapp' => '081298765432',
            'gender' => 'L',
            'birth_place' => 'Garut',
            'birth_date' => '1995-05-05',
            'citizenship' => 'WNI',
            'religion' => 'Islam',
            'marital_status' => 'belum_kawin',
            'address' => 'Jl. Uji No. 10',
            'province' => 'Jawa Barat',
            'city' => 'Garut',
            'district' => 'Tarogong',
            'village' => 'Sukakarya',
            'postal_code' => '44151',
            'education_level' => 'S1',
            'program_study' => 'Teknik Informatika',
            'graduation_year' => 2018,
            'diploma_number' => 'IJZ-2018-001',
            'occupation' => 'Analis Sistem',
            'employment_status' => 'bekerja',
            'employment_field' => 'Teknologi Informasi',
            'institution_name' => 'PT Contoh Uji',
            'company_address' => 'Jl. Perusahaan No. 2',
            'position' => 'Staf Analis',
            'work_experience' => '3 tahun sebagai analis sistem',
            'notes' => 'Catatan uji.',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function user(UserRole $role, array $attributes = []): User
    {
        return User::factory()->withRole($role)->create($attributes);
    }
}
