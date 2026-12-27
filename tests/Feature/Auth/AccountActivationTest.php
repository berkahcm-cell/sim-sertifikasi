<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use App\Modules\UserManagement\Models\AccountInvitation;
use App\Modules\UserManagement\Services\AccountInvitationService;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountActivationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_invited_user_can_activate_account_and_set_password_once(): void
    {
        $user = User::factory()->create([
            'name' => 'Asesi Undangan',
            'email' => 'undangan.asesi@example.test',
            'password' => Hash::make('acak-tidak-dipakai'),
            'is_active' => false,
            'email_verified_at' => null,
        ]);

        $token = app(AccountInvitationService::class)->issue(
            $user,
            UserRole::Asesi->value,
            null,
            'applicant_import',
        );

        $this->assertDatabaseHas('account_invitations', [
            'user_id' => $user->id,
            'role' => 'asesi',
            'context' => 'applicant_import',
            'accepted_at' => null,
        ]);
        // Token mentah tidak pernah disimpan di database.
        $this->assertDatabaseMissing('account_invitations', ['token_hash' => $token]);
        $this->assertDatabaseHas('account_invitations', ['token_hash' => hash('sha256', $token)]);

        $url = route('account.activation.show', ['token' => $token]);

        $this->get($url)
            ->assertOk()
            ->assertSee('Aktivasi Akun')
            ->assertSee('undangan.asesi@example.test');

        $this->post(route('account.activation.store', ['token' => $token]), [
            'password' => 'Pendek',
            'password_confirmation' => 'Pendek',
        ])->assertSessionHasErrors('password');

        $this->post(route('account.activation.store', ['token' => $token]), [
            'password' => 'PasswordBaru123',
            'password_confirmation' => 'PasswordBaru123',
        ])->assertRedirect(route('login'))
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertTrue($user->is_active);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check('PasswordBaru123', $user->password));
        $this->assertSame(['asesi'], $user->getRoleNames()->all());

        $invitation = AccountInvitation::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertNotNull($invitation->accepted_at);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'account.activated',
            'entity_id' => $user->id,
        ]);

        // Token sekali pakai: penggunaan ulang ditolak dan password tidak berubah.
        $this->from($url)->post(route('account.activation.store', ['token' => $token]), [
            'password' => 'PasswordLain123',
            'password_confirmation' => 'PasswordLain123',
        ])->assertSessionHasErrors('token');

        $this->assertTrue(Hash::check('PasswordBaru123', $user->fresh()->password));
    }

    public function test_invalid_expired_or_reused_token_does_not_activate_anyone(): void
    {
        $this->get(route('account.activation.show', ['token' => 'token-palsu']))
            ->assertOk()
            ->assertSee('tidak valid');

        $user = User::factory()->create([
            'is_active' => false,
            'email_verified_at' => null,
        ]);

        $token = app(AccountInvitationService::class)->issue($user, UserRole::Asesi->value);
        AccountInvitation::query()->where('user_id', $user->id)->update(['expires_at' => now()->subMinute()]);

        $this->get(route('account.activation.show', ['token' => $token]))
            ->assertOk()
            ->assertSee('tidak valid');

        $this->post(route('account.activation.store', ['token' => $token]), [
            'password' => 'PasswordBaru123',
            'password_confirmation' => 'PasswordBaru123',
        ])->assertSessionHasErrors('token');

        $this->assertFalse($user->fresh()->is_active);
        $this->assertFalse($user->fresh()->hasRole('asesi'));
    }

    public function test_activation_does_not_escalate_role_of_existing_multi_role_user(): void
    {
        $user = User::factory()->withRole(UserRole::AdminLsp)->create([
            'is_active' => false,
            'email_verified_at' => null,
        ]);

        $token = app(AccountInvitationService::class)->issue($user, UserRole::Asesi->value);

        $this->from(route('account.activation.show', ['token' => $token]))
            ->post(route('account.activation.store', ['token' => $token]), [
                'password' => 'PasswordBaru123',
                'password_confirmation' => 'PasswordBaru123',
            ])->assertSessionHasErrors('token');

        $user->refresh();
        $this->assertFalse($user->is_active);
        $this->assertFalse($user->hasRole(UserRole::Asesi->value));
        $this->assertTrue($user->hasRole(UserRole::AdminLsp->value));
    }
}
