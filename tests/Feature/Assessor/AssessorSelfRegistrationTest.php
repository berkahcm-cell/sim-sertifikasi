<?php

namespace Tests\Feature\Assessor;

use App\Enums\AssessorStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\UserManagement\Models\Assessor;
use App\Modules\UserManagement\Models\AssessorRegistrationRequest;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AssessorSelfRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_public_registration_page_and_login_link_are_available(): void
    {
        $this->get(route('register.asesor.form'))
            ->assertOk()
            ->assertSee('Pendaftaran Akun Asesor')
            ->assertSee('bukan')
            ->assertSee('name="national_id"', false)
            ->assertSee('name="terms"', false);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('register.asesor.form'))
            ->assertSee(route('register.asesi.form'));
    }

    public function test_successful_registration_creates_pending_request_and_verification_creates_active_asesor(): void
    {
        $payload = $this->validPayload();

        $response = $this->post(route('register.asesor.store'), $payload);

        $registration = AssessorRegistrationRequest::query()->firstOrFail();
        $response->assertRedirect(route('register.asesor.status', ['registration' => $registration->uuid]));

        // Akun dan profil asesor belum dibuat sebelum email diverifikasi.
        $this->assertSame(0, User::query()->count());
        $this->assertSame(0, Assessor::query()->count());
        $this->assertSame('pending_verification', $registration->status);
        $this->assertSame('3201010101012102', $registration->national_id);
        $this->assertSame('Teknologi Informasi', $registration->competency_field);
        $this->assertSame('SERT-ASR-001', $registration->certificate_number);
        $this->assertNotSame('Rahasia123', $registration->password);
        $this->assertTrue(Hash::check('Rahasia123', $registration->password));
        $this->assertNotNull($registration->terms_accepted_at);
        $this->assertNotNull($registration->expires_at);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'assessor.registration_submitted',
            'entity_id' => $registration->id,
        ]);

        $verifyUrl = URL::temporarySignedRoute(
            'register.asesor.verify',
            $registration->expires_at,
            ['registration' => $registration->uuid],
        );

        $this->get($verifyUrl)->assertOk()->assertSee('Verifikasi Email Pendaftaran Asesor');

        $this->post($verifyUrl)
            ->assertRedirect(route('register.asesor.status', ['registration' => $registration->uuid]))
            ->assertSessionHasNoErrors();

        $user = User::query()->where('email', 'asesor.baru@example.test')->firstOrFail();
        $this->assertTrue($user->is_active);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame(['asesor'], $user->getRoleNames()->all());
        $this->assertFalse($user->hasRole(UserRole::Asesi->value));
        $this->assertTrue(Hash::check('Rahasia123', $user->password));

        $assessor = Assessor::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertMatchesRegularExpression('/^ASR-\d{8}-\d{6}$/', $assessor->registration_number);
        $this->assertSame('Asesor Baru Mandiri', $assessor->name);
        $this->assertSame('S.Kom.', $assessor->title);
        $this->assertSame('3201010101012102', $assessor->national_id);
        $this->assertSame('Teknologi Informasi', $assessor->competency_field);
        $this->assertSame('SERT-ASR-001', $assessor->certificate_number);
        $this->assertSame('asesor.baru@example.test', $assessor->email);
        $this->assertSame(AssessorStatus::Active, $assessor->status);
        $this->assertTrue($assessor->is_active);
        $this->assertStringContainsString($registration->uuid, (string) $assessor->notes);

        $registration->refresh();
        $this->assertSame('verified', $registration->status);
        $this->assertSame('email_link', $registration->verification_method);
        $this->assertSame($user->id, $registration->user_id);
        $this->assertSame($assessor->id, $registration->assessor_id);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'assessor.registration_verified',
            'entity_id' => $user->id,
        ]);

        $this->get(route('register.asesor.status', ['registration' => $registration->uuid]))
            ->assertOk()
            ->assertSee('Terverifikasi');

        // Verifikasi ulang bersifat idempoten, tidak membuat akun kedua.
        $this->post($verifyUrl)->assertRedirect();
        $this->assertSame(1, User::query()->count());
        $this->assertSame(1, Assessor::query()->count());
    }

    public function test_duplicate_email_is_rejected_case_insensitively(): void
    {
        User::factory()->create(['email' => 'sudah.ada@example.test']);

        $this->post(route('register.asesor.store'), $this->validPayload([
            'email' => 'SUDAH.ADA@example.test',
        ]))->assertSessionHasErrors('email');

        $this->assertSame(0, AssessorRegistrationRequest::query()->count());
        $this->assertSame(1, User::query()->count());
    }

    public function test_duplicate_national_id_is_rejected(): void
    {
        Assessor::factory()->create(['national_id' => '3201010101012102']);

        $this->post(route('register.asesor.store'), $this->validPayload([
            'national_id' => '3201 0101 0101 2102',
        ]))->assertSessionHasErrors('national_id');

        $this->assertSame(0, AssessorRegistrationRequest::query()->count());
    }

    public function test_duplicate_pending_registration_is_rejected(): void
    {
        $this->post(route('register.asesor.store'), $this->validPayload())
            ->assertSessionHasNoErrors();

        $this->post(route('register.asesor.store'), $this->validPayload())
            ->assertSessionHasErrors(['email', 'national_id']);

        $this->assertSame(1, AssessorRegistrationRequest::query()->count());
    }

    public function test_public_registration_cannot_manipulate_role_and_honeypot_is_rejected(): void
    {
        $this->post(route('register.asesor.store'), $this->validPayload([
            'website' => 'https://spam.example',
        ]))->assertSessionHasErrors('website');

        $this->assertSame(0, AssessorRegistrationRequest::query()->count());

        $this->post(route('register.asesor.store'), $this->validPayload([
            'role' => 'superadmin',
            'roles' => ['superadmin', 'admin_lsp'],
            'is_active' => 1,
            'email_verified_at' => now()->toDateTimeString(),
        ]))->assertSessionHasNoErrors();

        $registration = AssessorRegistrationRequest::query()->firstOrFail();
        $verifyUrl = URL::temporarySignedRoute(
            'register.asesor.verify',
            $registration->expires_at,
            ['registration' => $registration->uuid],
        );

        $this->post($verifyUrl)->assertRedirect();

        $user = User::query()->where('email', 'asesor.baru@example.test')->firstOrFail();
        $this->assertSame(['asesor'], $user->getRoleNames()->all());
        $this->assertFalse($user->hasRole(UserRole::Superadmin->value));
        $this->assertFalse($user->hasRole(UserRole::AdminLsp->value));
    }

    public function test_invalid_payload_is_rejected_without_storing_request(): void
    {
        $this->post(route('register.asesor.store'), $this->validPayload([
            'national_id' => '123',
            'email' => 'bukan-email',
            'password' => 'short',
            'password_confirmation' => 'different',
            'terms' => '0',
        ]))->assertSessionHasErrors(['national_id', 'email', 'password', 'terms']);

        $this->assertSame(0, AssessorRegistrationRequest::query()->count());
    }

    public function test_verification_requires_valid_signature_and_unexpired_request(): void
    {
        $this->post(route('register.asesor.store'), $this->validPayload())->assertSessionHasNoErrors();
        $registration = AssessorRegistrationRequest::query()->firstOrFail();

        // Tanpa signature -> ditolak middleware signed.
        $this->get(route('register.asesor.verify', ['registration' => $registration->uuid]))->assertForbidden();
        $this->post(route('register.asesor.verify.confirm', ['registration' => $registration->uuid]))->assertForbidden();

        // Request kedaluwarsa di database meskipun URL masih bertanda tangan valid.
        $registration->forceFill(['expires_at' => now()->subHour()])->save();
        $verifyUrl = URL::temporarySignedRoute(
            'register.asesor.verify',
            now()->addHour(),
            ['registration' => $registration->uuid],
        );

        $this->post($verifyUrl)->assertRedirect(route('register.asesor.status', ['registration' => $registration->uuid]));
        $this->assertSame('expired', $registration->fresh()->status);
        $this->assertSame(0, User::query()->count());
        $this->assertSame(0, Assessor::query()->count());
    }

    public function test_registration_rate_limit_blocks_excessive_requests(): void
    {
        $payload = $this->validPayload(['email' => 'bukan-email']);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('register.asesor.store'), $payload)->assertRedirect();
        }

        $this->post(route('register.asesor.store'), $payload)->assertStatus(429);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Asesor Baru Mandiri',
            'title' => 'S.Kom.',
            'national_id' => '3201010101012102',
            'competency_field' => 'Teknologi Informasi',
            'certificate_number' => 'SERT-ASR-001',
            'email' => 'asesor.baru@example.test',
            'phone' => '081234567802',
            'address' => 'Jl. Pendaftaran Asesor No. 11, Garut',
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
            'terms' => '1',
        ], $overrides);
    }
}
