<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BootstrapSuperadminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    public function test_command_creates_a_superadmin_with_an_explicit_password(): void
    {
        $this->artisan('app:bootstrap-superadmin', [
            '--name' => 'Super Admin',
            '--email' => 'superadmin@example.test',
            '--username' => 'superadmin',
            '--password' => 'Sup3rSecurePass',
        ])->assertSuccessful();

        $user = User::query()->where('email', 'superadmin@example.test')->firstOrFail();

        $this->assertTrue($user->hasRole(UserRole::Superadmin->value));
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('Sup3rSecurePass', $user->password));
    }

    public function test_command_rejects_a_weak_password(): void
    {
        $this->artisan('app:bootstrap-superadmin', [
            '--name' => 'Super Admin',
            '--email' => 'weak@example.test',
            '--username' => 'weakadmin',
            '--password' => 'weak',
        ])->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'weak@example.test']);
    }
}
