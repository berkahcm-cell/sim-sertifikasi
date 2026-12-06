<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_dashboard_uses_the_adminlte_layout_for_authenticated_user(): void
    {
        $user = User::factory()->withRole(UserRole::AdminLsp)->create(['name' => 'Pengguna Dashboard']);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response
            ->assertOk()
            ->assertSee('SIM-SERTI KOMSINDO')
            ->assertSee('Sistem Informasi Manajemen Sertifikasi Kompetensi')
            ->assertSee('Selamat datang, Pengguna Dashboard')
            ->assertSee('Admin LSP')
            ->assertSee('layout-fixed', false)
            ->assertSee('app-sidebar', false)
            ->assertSee('Dashboard')
            ->assertSee(route('health'));
    }

    public function test_dashboard_lists_module_placeholders(): void
    {
        $user = User::factory()->withRole(UserRole::AdminLsp)->create();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response
            ->assertOk()
            ->assertSee('User Management')
            ->assertSee('Partner Management')
            ->assertSee('TUK Management')
            ->assertSee('Scheme Management')
            ->assertSee('Applicant Management')
            ->assertSee('Registration')
            ->assertSee('Assessment')
            ->assertSee('Scheduling')
            ->assertSee('Certification')
            ->assertSee('Reporting')
            ->assertSee('Notification');
    }
}
