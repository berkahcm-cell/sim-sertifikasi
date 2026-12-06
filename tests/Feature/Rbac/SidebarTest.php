<?php

namespace Tests\Feature\Rbac;

use App\Enums\UserRole;
use App\Models\User;
use App\Modules\PartnerManagement\Models\Mitra;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_admin_mitra_sees_only_partner_scoped_menu_items(): void
    {
        $mitra = Mitra::factory()->create();
        $user = User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => $mitra->id]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response
            ->assertOk()
            ->assertSee('Dashboard Mitra')
            ->assertSee('Profil Mitra Saya')
            ->assertSee('Data Peserta')
            ->assertDontSee(route('users.index'))
            ->assertDontSee(route('roles.index'))
            ->assertDontSee(route('permissions.index'));
    }

    public function test_superadmin_sees_administration_and_audit_menu(): void
    {
        $user = User::factory()->withRole(UserRole::Superadmin)->create();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response
            ->assertOk()
            ->assertSee(route('users.index'))
            ->assertSee(route('roles.index'))
            ->assertSee(route('permissions.index'))
            ->assertSee('Audit Log');
    }

    public function test_asesi_does_not_see_internal_administration_menu(): void
    {
        $user = User::factory()->withRole(UserRole::Asesi)->create();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response
            ->assertOk()
            ->assertSee('Dashboard Asesi')
            ->assertSee('Pendaftaran Saya')
            ->assertDontSee(route('users.index'))
            ->assertDontSee(route('roles.index'));
    }
}
