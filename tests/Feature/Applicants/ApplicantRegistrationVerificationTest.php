<?php

namespace Tests\Feature\Applicants;

use App\Enums\UserRole;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Applicants\Mail\ApplicantRegistrationVerificationMail;
use App\Modules\Applicants\Models\ApplicantRegistrationRequest;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class ApplicantRegistrationVerificationTest extends TestCase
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
                ->get(route('applicant-registrations.index'))
                ->assertOk()
                ->assertSee('Verifikasi Pendaftaran Akun')
                ->assertSee($registration->email);

            $this->actingAs($user)
                ->get(route('applicant-registrations.show', $registration))
                ->assertOk()
                ->assertSee($registration->name)
                ->assertSee('Tindakan Verifikasi');
        }

        foreach ([UserRole::Asesi, UserRole::AdminMitra, UserRole::Direktur, UserRole::Asesor] as $role) {
            $user = User::factory()->withRole($role)->create();

            $this->actingAs($user)
                ->get(route('applicant-registrations.index'))
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route('applicant-registrations.show', $registration))
                ->assertForbidden();

            $this->actingAs($user)
                ->post(route('applicant-registrations.verify', $registration))
                ->assertForbidden();
        }
    }

    public function test_admin_can_verify_pending_registration_and_activate_asesi_account(): void
    {
        $registration = $this->makeRegistration();
        $actor = User::factory()->withRole(UserRole::AdminTuk)->create();

        $this->actingAs($actor)
            ->post(route('applicant-registrations.verify', $registration))
            ->assertRedirect(route('applicant-registrations.show', $registration))
            ->assertSessionHas('success');

        $registration->refresh();
        $this->assertSame('verified', $registration->status);
        $this->assertSame('admin', $registration->verification_method);
        $this->assertSame($actor->id, $registration->verified_by);
        $this->assertNotNull($registration->verified_at);

        $user = User::query()->where('email', 'verifikasi.admin@example.test')->firstOrFail();
        $this->assertTrue($user->is_active);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame(['asesi'], $user->getRoleNames()->all());

        $applicant = Applicant::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame($registration->nik, $applicant->nik);
        $this->assertSame($user->id, $registration->user_id);
        $this->assertSame($applicant->id, $registration->applicant_id);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $actor->id,
            'action' => 'applicant.registration_verified',
            'entity_type' => $user->getMorphClass(),
            'entity_id' => $user->id,
        ]);

        $this->actingAs($actor)
            ->get(route('applicant-registrations.show', $registration))
            ->assertOk()
            ->assertSee('Verifikasi manual admin');
    }

    public function test_admin_can_resend_verification_email_and_reject_registration(): void
    {
        Mail::fake();
        $registration = $this->makeRegistration();
        $actor = User::factory()->withRole(UserRole::AdminLsp)->create();
        $oldExpiry = $registration->expires_at->copy();

        $this->actingAs($actor)
            ->post(route('applicant-registrations.resend', $registration))
            ->assertRedirect(route('applicant-registrations.show', $registration))
            ->assertSessionHas('success');

        $registration->refresh();
        $this->assertSame('pending_verification', $registration->status);
        $this->assertSame(1, $registration->resend_count);
        $this->assertTrue($registration->expires_at->greaterThan($oldExpiry));
        $this->assertNotNull($registration->verification_sent_at);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $actor->id,
            'action' => 'applicant.registration_verification_resent',
        ]);

        Mail::assertSent(ApplicantRegistrationVerificationMail::class, function (ApplicantRegistrationVerificationMail $mail) use ($registration): bool {
            return $mail->hasTo('verifikasi.admin@example.test')
                && str_contains($mail->verificationUrl, $registration->uuid);
        });

        $this->actingAs($actor)
            ->post(route('applicant-registrations.reject', $registration), [
                'reason' => 'Data identitas tidak sesuai dokumen pendukung.',
            ])
            ->assertRedirect(route('applicant-registrations.show', $registration))
            ->assertSessionHas('success');

        $registration->refresh();
        $this->assertSame('rejected', $registration->status);
        $this->assertSame($actor->id, $registration->rejected_by);
        $this->assertSame('Data identitas tidak sesuai dokumen pendukung.', $registration->rejection_reason);
        $this->assertNotNull($registration->rejected_at);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $actor->id,
            'action' => 'applicant.registration_rejected',
        ]);

        // Pendaftaran yang ditolak tidak bisa diverifikasi atau dikirimi ulang.
        $this->actingAs($actor)
            ->post(route('applicant-registrations.verify', $registration))
            ->assertSessionHasErrors('verification');

        $this->assertSame(0, User::query()->where('email', 'verifikasi.admin@example.test')->count());

        $this->actingAs($actor)
            ->post(route('applicant-registrations.resend', $registration))
            ->assertSessionHasErrors('verification');
    }

    public function test_reject_requires_reason_and_expired_registration_cannot_be_manually_verified(): void
    {
        $registration = $this->makeRegistration([
            'expires_at' => now()->subHour(),
        ]);
        $actor = User::factory()->withRole(UserRole::AdminTuk)->create();

        $this->actingAs($actor)
            ->post(route('applicant-registrations.verify', $registration))
            ->assertRedirect(route('applicant-registrations.show', $registration))
            ->assertSessionHasErrors('verification');

        $registration->refresh();
        $this->assertSame('expired', $registration->status);
        $this->assertSame(0, User::query()->where('email', 'verifikasi.admin@example.test')->count());

        $this->actingAs($actor)
            ->post(route('applicant-registrations.reject', $registration), [
                'reason' => '',
            ])
            ->assertSessionHasErrors('reason');
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeRegistration(array $overrides = []): ApplicantRegistrationRequest
    {
        return ApplicantRegistrationRequest::create(array_merge([
            'uuid' => (string) Str::uuid(),
            'name' => 'Asesi Verifikasi Admin',
            'nik' => '3201010101012998',
            'birth_place' => 'Bandung',
            'birth_date' => '1994-03-21',
            'gender' => 'L',
            'email' => 'verifikasi.admin@example.test',
            'phone' => '081234567898',
            'address' => 'Jl. Verifikasi No. 8',
            'password' => Hash::make('Rahasia123'),
            'terms_accepted_at' => now(),
            'status' => 'pending_verification',
            'verification_sent_at' => now(),
            'expires_at' => now()->addHours(4),
        ], $overrides));
    }
}
