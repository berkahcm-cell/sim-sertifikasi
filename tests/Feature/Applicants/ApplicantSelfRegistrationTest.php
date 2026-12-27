<?php

namespace Tests\Feature\Applicants;

use App\Enums\EntityStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Applicants\Models\ApplicantRegistrationRequest;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ApplicantSelfRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_public_registration_page_and_login_link_are_available(): void
    {
        $this->get(route('register.asesi.form'))
            ->assertOk()
            ->assertSee('Pendaftaran Akun Asesi')
            ->assertSee('bukan')
            ->assertSee('name="nik"', false)
            ->assertSee('name="terms"', false);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('register.asesi.form'));
    }

    public function test_successful_registration_creates_pending_request_and_verification_creates_active_asesi(): void
    {
        $payload = $this->validPayload();

        $response = $this->post(route('register.asesi.store'), $payload);

        $registration = ApplicantRegistrationRequest::query()->firstOrFail();
        $response->assertRedirect(route('register.asesi.status', ['registration' => $registration->uuid]));

        // Akun belum dibuat sebelum email diverifikasi.
        $this->assertSame(0, User::query()->count());
        $this->assertSame(0, Applicant::query()->count());
        $this->assertSame('pending_verification', $registration->status);
        $this->assertNotSame('Rahasia123', $registration->password);
        $this->assertTrue(Hash::check('Rahasia123', $registration->password));
        $this->assertNotNull($registration->terms_accepted_at);
        $this->assertNotNull($registration->expires_at);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'applicant.registration_submitted',
            'entity_id' => $registration->id,
        ]);

        $verifyUrl = URL::temporarySignedRoute(
            'register.asesi.verify',
            $registration->expires_at,
            ['registration' => $registration->uuid],
        );

        $this->get($verifyUrl)->assertOk()->assertSee('Verifikasi Email Pendaftaran');

        $this->post($verifyUrl)
            ->assertRedirect(route('register.asesi.status', ['registration' => $registration->uuid]))
            ->assertSessionHasNoErrors();

        $user = User::query()->where('email', 'asesi.baru@example.test')->firstOrFail();
        $this->assertTrue($user->is_active);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame(['asesi'], $user->getRoleNames()->all());
        $this->assertTrue(Hash::check('Rahasia123', $user->password));

        $applicant = Applicant::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame('3201010101012101', $applicant->nik);
        $this->assertSame('Asesi Baru Mandiri', $applicant->name);
        $this->assertSame(EntityStatus::Active, $applicant->status);
        $this->assertSame('asesi.baru@example.test', $applicant->email);

        $registration->refresh();
        $this->assertSame('verified', $registration->status);
        $this->assertSame($user->id, $registration->user_id);
        $this->assertSame($applicant->id, $registration->applicant_id);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'applicant.registration_verified',
            'entity_id' => $user->id,
        ]);

        $this->get(route('register.asesi.status', ['registration' => $registration->uuid]))
            ->assertOk()
            ->assertSee('Terverifikasi');

        // Verifikasi ulang bersifat idempoten, tidak membuat akun kedua.
        $this->post($verifyUrl)->assertRedirect();
        $this->assertSame(1, User::query()->count());
        $this->assertSame(1, Applicant::query()->count());
    }

    public function test_duplicate_email_is_rejected_case_insensitively(): void
    {
        Applicant::factory()->create(['email' => 'sudah.ada@example.test']);

        $this->post(route('register.asesi.store'), $this->validPayload([
            'email' => 'SUDAH.ADA@example.test',
        ]))->assertSessionHasErrors('email');

        $this->assertSame(0, ApplicantRegistrationRequest::query()->count());
        $this->assertSame(0, User::query()->count());
    }

    public function test_duplicate_nik_is_rejected(): void
    {
        Applicant::factory()->create(['nik' => '3201010101012101']);

        $this->post(route('register.asesi.store'), $this->validPayload([
            'nik' => '3201 0101 0101 2101',
        ]))->assertSessionHasErrors('nik');

        $this->assertSame(0, ApplicantRegistrationRequest::query()->count());
    }

    public function test_duplicate_pending_registration_is_rejected(): void
    {
        $this->post(route('register.asesi.store'), $this->validPayload())
            ->assertSessionHasNoErrors();

        $this->post(route('register.asesi.store'), $this->validPayload())
            ->assertSessionHasErrors(['email', 'nik']);

        $this->assertSame(1, ApplicantRegistrationRequest::query()->count());
    }

    public function test_public_registration_cannot_manipulate_role_and_honeypot_is_rejected(): void
    {
        $this->post(route('register.asesi.store'), $this->validPayload([
            'website' => 'https://spam.example',
        ]))->assertSessionHasErrors('website');

        $this->assertSame(0, ApplicantRegistrationRequest::query()->count());

        $this->post(route('register.asesi.store'), $this->validPayload([
            'role' => 'superadmin',
            'roles' => ['superadmin', 'admin_lsp'],
            'is_active' => 1,
            'email_verified_at' => now()->toDateTimeString(),
        ]))->assertSessionHasNoErrors();

        $registration = ApplicantRegistrationRequest::query()->firstOrFail();
        $verifyUrl = URL::temporarySignedRoute(
            'register.asesi.verify',
            $registration->expires_at,
            ['registration' => $registration->uuid],
        );

        $this->post($verifyUrl)->assertRedirect();

        $user = User::query()->where('email', 'asesi.baru@example.test')->firstOrFail();
        $this->assertSame(['asesi'], $user->getRoleNames()->all());
        $this->assertFalse($user->hasRole(UserRole::Superadmin->value));
        $this->assertFalse($user->hasRole(UserRole::AdminLsp->value));
    }

    public function test_invalid_payload_is_rejected_without_storing_request(): void
    {
        $this->post(route('register.asesi.store'), $this->validPayload([
            'nik' => '123',
            'email' => 'bukan-email',
            'password' => 'short',
            'password_confirmation' => 'different',
            'terms' => '0',
        ]))->assertSessionHasErrors(['nik', 'email', 'password', 'terms']);

        $this->assertSame(0, ApplicantRegistrationRequest::query()->count());
    }

    public function test_verification_requires_valid_signature_and_unexpired_request(): void
    {
        $this->post(route('register.asesi.store'), $this->validPayload())->assertSessionHasNoErrors();
        $registration = ApplicantRegistrationRequest::query()->firstOrFail();

        // Tanpa signature -> ditolak middleware signed.
        $this->get(route('register.asesi.verify', ['registration' => $registration->uuid]))->assertForbidden();
        $this->post(route('register.asesi.verify.confirm', ['registration' => $registration->uuid]))->assertForbidden();

        // Request kedaluwarsa di database meskipun URL masih bertanda tangan valid.
        $registration->forceFill(['expires_at' => now()->subHour()])->save();
        $verifyUrl = URL::temporarySignedRoute(
            'register.asesi.verify',
            now()->addHour(),
            ['registration' => $registration->uuid],
        );

        $this->post($verifyUrl)->assertRedirect(route('register.asesi.status', ['registration' => $registration->uuid]));
        $this->assertSame('expired', $registration->fresh()->status);
        $this->assertSame(0, User::query()->count());
        $this->assertSame(0, Applicant::query()->count());
    }

    public function test_registration_rate_limit_blocks_excessive_requests(): void
    {
        $payload = $this->validPayload(['email' => 'bukan-email']);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('register.asesi.store'), $payload)->assertRedirect();
        }

        $this->post(route('register.asesi.store'), $payload)->assertStatus(429);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Asesi Baru Mandiri',
            'nik' => '3201010101012101',
            'birth_place' => 'Garut',
            'birth_date' => '1996-04-12',
            'gender' => 'L',
            'email' => 'asesi.baru@example.test',
            'phone' => '081234567801',
            'address' => 'Jl. Pendaftaran No. 10, Garut',
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
            'terms' => '1',
        ], $overrides);
    }
}
