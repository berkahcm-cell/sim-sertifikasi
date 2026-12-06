<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Modules\UserManagement\Models\UserLoginLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_available_to_guests(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk ke akun Anda')
            ->assertSee('SIM-SERTI');
    }

    public function test_dashboard_requires_authentication(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_authenticated_user_cannot_open_login_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('login'))->assertRedirect(route('dashboard'));
    }

    public function test_user_can_login_with_email(): void
    {
        $user = User::factory()->create([
            'email' => 'user@example.test',
            'password' => Hash::make('Secret123!'),
        ]);

        $response = $this->post(route('login.store'), [
            'login' => 'user@example.test',
            'password' => 'Secret123!',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);

        $this->assertDatabaseHas('user_login_logs', [
            'user_id' => $user->id,
            'status' => 'success',
        ]);
    }

    public function test_user_can_login_with_username(): void
    {
        $user = User::factory()->create([
            'username' => 'budi.asesi',
            'password' => Hash::make('Secret123!'),
        ]);

        $this->post(route('login.store'), [
            'login' => 'budi.asesi',
            'password' => 'Secret123!',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_session_is_regenerated_after_login(): void
    {
        $user = User::factory()->create(['password' => Hash::make('Secret123!')]);

        $this->get(route('login'));
        $before = session()->getId();

        $this->post(route('login.store'), [
            'login' => $user->email,
            'password' => 'Secret123!',
        ]);

        $this->assertNotSame($before, session()->getId());
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('Secret123!')]);

        $this->from(route('login'))
            ->post(route('login.store'), [
                'login' => $user->email,
                'password' => 'WrongPassword',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('login');

        $this->assertGuest();
        $this->assertDatabaseHas('user_login_logs', ['status' => 'failed']);
    }

    public function test_login_fails_for_unknown_account_without_disclosing_existence(): void
    {
        $this->from(route('login'))
            ->post(route('login.store'), [
                'login' => 'missing@example.test',
                'password' => 'Whatever123!',
            ])
            ->assertSessionHasErrors(['login' => 'Email/username atau password tidak sesuai.']);

        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->inactive()->create(['password' => Hash::make('Secret123!')]);

        $this->from(route('login'))
            ->post(route('login.store'), [
                'login' => $user->email,
                'password' => 'Secret123!',
            ])
            ->assertSessionHasErrors('login');

        $this->assertGuest();
        $this->assertDatabaseHas('user_login_logs', [
            'user_id' => $user->id,
            'status' => 'inactive',
        ]);
    }

    public function test_login_is_throttled_after_repeated_failures(): void
    {
        $user = User::factory()->create(['password' => Hash::make('Secret123!')]);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), [
                'login' => $user->email,
                'password' => 'WrongPassword',
            ]);
        }

        $this->post(route('login.store'), [
            'login' => $user->email,
            'password' => 'Secret123!',
        ])->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_logout_invalidates_the_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_login_history_is_recorded_for_success_and_failure(): void
    {
        $user = User::factory()->create(['password' => Hash::make('Secret123!')]);

        $this->post(route('login.store'), ['login' => $user->email, 'password' => 'bad']);
        $this->post(route('login.store'), ['login' => $user->email, 'password' => 'Secret123!']);

        $this->assertSame(2, UserLoginLog::query()->count());
        $this->assertDatabaseHas('user_login_logs', ['status' => 'failed', 'user_id' => $user->id]);
        $this->assertDatabaseHas('user_login_logs', ['status' => 'success', 'user_id' => $user->id]);
    }
}
