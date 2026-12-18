<?php

namespace Tests\Feature\Registration;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplicantRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_guest_can_open_applicant_registration_page(): void
    {
        $this->get(route('applicant.register'))
            ->assertOk()
            ->assertSee('Daftar Akun Asesi')
            ->assertSee('NIK');
    }

    public function test_applicant_can_register_account_and_is_logged_in(): void
    {
        $response = $this->post(route('applicant.register.store'), $this->payload());

        $user = User::query()->where('email', 'asesi.baru@example.test')->firstOrFail();

        $response->assertRedirect(route('applicant.profile.edit'));
        $response->assertSessionHas('success');
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->is_active);
        $this->assertTrue($user->hasRole(UserRole::Asesi->value));
        $this->assertSame('asesi_baru', $user->username);

        $applicant = Applicant::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame('3201010101010001', $applicant->nik);
        $this->assertSame('Budi Santoso', $applicant->name);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'applicant.account_registered',
            'entity_id' => $applicant->id,
        ]);
    }

    public function test_registration_rejects_duplicate_email_and_nik(): void
    {
        $this->post(route('applicant.register.store'), $this->payload())->assertRedirect();
        auth()->logout();

        $this->post(route('applicant.register.store'), $this->payload([
            'username' => 'asesi_kedua',
        ]))->assertSessionHasErrors(['email', 'nik']);

        $this->assertSame(1, User::query()->count());
    }

    public function test_registration_enforces_password_policy_and_terms(): void
    {
        $this->post(route('applicant.register.store'), $this->payload([
            'password' => 'pendek',
            'password_confirmation' => 'pendek',
            'terms' => null,
        ]))->assertSessionHasErrors(['password', 'terms']);

        $this->assertSame(0, User::query()->count());
    }

    public function test_new_applicant_can_login_with_created_credentials(): void
    {
        $this->post(route('applicant.register.store'), $this->payload());
        auth()->logout();

        $this->post(route('login.store'), [
            'login' => 'asesi.baru@example.test',
            'password' => 'Rahasia2026Uji',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
    }

    public function test_applicant_can_update_own_profile_and_nik_is_masked_in_audit(): void
    {
        $user = $this->userWithRole(UserRole::Asesi);
        $applicant = Applicant::factory()->create([
            'user_id' => $user->id,
            'nik' => '3201010101010001',
            'name' => 'Nama Awal',
        ]);

        $this->actingAs($user)
            ->put(route('applicant.profile.update'), [
                'name' => 'Nama Baru',
                'nik' => '3201010101010001',
                'birth_place' => 'Bandung',
                'birth_date' => '1995-05-05',
                'gender' => 'L',
                'address' => 'Jl. Baru No. 1',
                'province' => 'Jawa Barat',
                'city' => 'Bandung',
                'district' => 'Coblong',
                'village' => 'Dago',
                'postal_code' => '40135',
                'phone' => '081234567890',
                'email' => 'profil.baru@example.test',
                'education_level' => 'S1',
                'occupation' => 'Analis',
                'institution_name' => 'PT Contoh',
                'position' => 'Staf',
            ])
            ->assertRedirect(route('applicant.profile.edit'));

        $this->assertSame('Nama Awal', $applicant->fresh()->name);
        $this->assertSame('Bandung', $applicant->fresh()->city);
        $this->assertDatabaseHas('applicant_identity_change_requests', [
            'applicant_id' => $applicant->id,
            'status' => 'pending',
        ]);

        $log = AuditLog::query()->where('action', 'applicant.profile_updated')->latest('id')->firstOrFail();
        $this->assertSame('************0001', $log->new_values['nik']);
        $this->assertStringNotContainsString('3201010101010001', json_encode($log->new_values));
    }

    public function test_non_asesi_role_cannot_open_applicant_profile(): void
    {
        $asesor = $this->userWithRole(UserRole::Asesor);

        $this->actingAs($asesor)->get(route('applicant.profile.edit'))->assertForbidden();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Budi Santoso',
            'username' => 'asesi_baru',
            'email' => 'asesi.baru@example.test',
            'phone' => '081234567890',
            'nik' => '3201010101010001',
            'birth_place' => 'Bandung',
            'birth_date' => '1998-01-01',
            'gender' => 'L',
            'password' => 'Rahasia2026Uji',
            'password_confirmation' => 'Rahasia2026Uji',
            'terms' => '1',
        ], $overrides);
    }

    private function userWithRole(UserRole $role, array $attributes = []): User
    {
        return User::factory()->withRole($role)->create($attributes);
    }
}
