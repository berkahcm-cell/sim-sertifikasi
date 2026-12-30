<?php

namespace Tests\Feature\Assessor;

use App\Enums\AssessorStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\UserManagement\Mail\AssessorRegistrationVerificationMail;
use App\Modules\UserManagement\Models\Assessor;
use App\Modules\UserManagement\Models\AssessorRegistrationRequest;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class AssessorRegistrationVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_only_superadmin_admin_lsp_and_admin_tuk_can_access_verification_screens(): void
    {
        $registration = $this->makeRegistration();

        foreach ([UserRole::Superadmin, UserRole::AdminLsp, UserRole::AdminTuk] as $role) {
            $user = User::factory()->withRole($role)->create();

            $this->actingAs($user)
                ->get(route('assessor-registrations.index'))
                ->assertOk()
                ->assertSee('Verifikasi Pendaftaran Akun Asesor')
                ->assertSee($registration->email);

            $this->actingAs($user)
                ->get(route('assessor-registrations.show', $registration))
                ->assertOk()
                ->assertSee($registration->name)
                ->assertSee('Tindakan Verifikasi');
        }

        foreach ([UserRole::Asesi, UserRole::AdminMitra, UserRole::Direktur, UserRole::Asesor] as $role) {
            $user = User::factory()->withRole($role)->create();

            $this->actingAs($user)
                ->get(route('assessor-registrations.index'))
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route('assessor-registrations.show', $registration))
                ->assertForbidden();

            $this->actingAs($user)
                ->post(route('assessor-registrations.verify', $registration))
                ->assertForbidden();
        }
    }

    public function test_admin_can_verify_pending_registration_and_activate_asesor_account(): void
    {
        $registration = $this->makeRegistration();
        $actor = User::factory()->withRole(UserRole::AdminTuk)->create();

        $this->actingAs($actor)
            ->post(route('assessor-registrations.verify', $registration))
            ->assertRedirect(route('assessor-registrations.show', $registration))
            ->assertSessionHas('success');

        $registration->refresh();
        $this->assertSame('verified', $registration->status);
        $this->assertSame('admin', $registration->verification_method);
        $this->assertSame($actor->id, $registration->verified_by);
        $this->assertNotNull($registration->verified_at);

        $user = User::query()->where('email', 'verifikasi.asesor@example.test')->firstOrFail();
        $this->assertTrue($user->is_active);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame(['asesor'], $user->getRoleNames()->all());

        $assessor = Assessor::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertMatchesRegularExpression('/^ASR-\d{8}-\d{6}$/', $assessor->registration_number);
        $this->assertSame('3201010101012199', $assessor->national_id);
        $this->assertSame('Teknologi Informasi', $assessor->competency_field);
        $this->assertSame(AssessorStatus::Active, $assessor->status);
        $this->assertTrue($assessor->is_active);
        $this->assertSame($user->id, $registration->user_id);
        $this->assertSame($assessor->id, $registration->assessor_id);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $actor->id,
            'action' => 'assessor.registration_verified',
            'entity_type' => $user->getMorphClass(),
            'entity_id' => $user->id,
        ]);

        $this->actingAs($actor)
            ->get(route('assessor-registrations.show', $registration))
            ->assertOk()
            ->assertSee('Verifikasi manual admin')
            ->assertSee($assessor->registration_number);
    }

    public function test_admin_can_resend_verification_email_and_reject_registration(): void
    {
        Mail::fake();
        $registration = $this->makeRegistration();
        $actor = User::factory()->withRole(UserRole::AdminLsp)->create();
        $oldExpiry = $registration->expires_at->copy();

        $this->actingAs($actor)
            ->post(route('assessor-registrations.resend', $registration))
            ->assertRedirect(route('assessor-registrations.show', $registration))
            ->assertSessionHas('success');

        $registration->refresh();
        $this->assertSame('pending_verification', $registration->status);
        $this->assertSame(1, $registration->resend_count);
        $this->assertTrue($registration->expires_at->greaterThan($oldExpiry));
        $this->assertNotNull($registration->verification_sent_at);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $actor->id,
            'action' => 'assessor.registration_verification_resent',
        ]);

        Mail::assertSent(AssessorRegistrationVerificationMail::class, function (AssessorRegistrationVerificationMail $mail) use ($registration): bool {
            return $mail->hasTo('verifikasi.asesor@example.test')
                && str_contains($mail->verificationUrl, $registration->uuid);
        });

        $this->actingAs($actor)
            ->post(route('assessor-registrations.reject', $registration), [
                'reason' => 'Data identitas tidak sesuai dokumen pendukung.',
            ])
            ->assertRedirect(route('assessor-registrations.show', $registration))
            ->assertSessionHas('success');

        $registration->refresh();
        $this->assertSame('rejected', $registration->status);
        $this->assertSame($actor->id, $registration->rejected_by);
        $this->assertSame('Data identitas tidak sesuai dokumen pendukung.', $registration->rejection_reason);
        $this->assertNotNull($registration->rejected_at);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $actor->id,
            'action' => 'assessor.registration_rejected',
        ]);

        // Pendaftaran yang ditolak tidak bisa diverifikasi atau dikirimi ulang.
        $this->actingAs($actor)
            ->post(route('assessor-registrations.verify', $registration))
            ->assertSessionHasErrors('verification');

        $this->assertSame(0, User::query()->where('email', 'verifikasi.asesor@example.test')->count());
        $this->assertSame(0, Assessor::query()->count());

        $this->actingAs($actor)
            ->post(route('assessor-registrations.resend', $registration))
            ->assertSessionHasErrors('verification');
    }

    public function test_reject_requires_reason_and_expired_registration_cannot_be_manually_verified(): void
    {
        $registration = $this->makeRegistration([
            'expires_at' => now()->subHour(),
        ]);
        $actor = User::factory()->withRole(UserRole::AdminTuk)->create();

        $this->actingAs($actor)
            ->post(route('assessor-registrations.verify', $registration))
            ->assertRedirect(route('assessor-registrations.show', $registration))
            ->assertSessionHasErrors('verification');

        $registration->refresh();
        $this->assertSame('expired', $registration->status);
        $this->assertSame(0, User::query()->where('email', 'verifikasi.asesor@example.test')->count());

        $this->actingAs($actor)
            ->post(route('assessor-registrations.reject', $registration), [
                'reason' => '',
            ])
            ->assertSessionHasErrors('reason');
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeRegistration(array $overrides = []): AssessorRegistrationRequest
    {
        return AssessorRegistrationRequest::create(array_merge([
            'uuid' => (string) Str::uuid(),
            'name' => 'Asesor Verifikasi Admin',
            'title' => 'M.Kom.',
            'national_id' => '3201010101012199',
            'competency_field' => 'Teknologi Informasi',
            'certificate_number' => 'SERT-ASR-ADMIN',
            'email' => 'verifikasi.asesor@example.test',
            'phone' => '081234567898',
            'address' => 'Jl. Verifikasi Asesor No. 8',
            'password' => Hash::make('Rahasia123'),
            'terms_accepted_at' => now(),
            'status' => 'pending_verification',
            'verification_sent_at' => now(),
            'expires_at' => now()->addHours(4),
        ], $overrides));
    }
}
