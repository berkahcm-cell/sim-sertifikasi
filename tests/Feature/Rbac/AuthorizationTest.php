<?php

namespace Tests\Feature\Rbac;

use App\Enums\UserRole;
use App\Models\User;
use App\Modules\UserManagement\Services\RoleManagementService;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_guest_cannot_access_protected_routes(): void
    {
        foreach (['dashboard', 'users.index', 'roles.index', 'permissions.index'] as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }
    }

    public function test_authenticated_user_without_role_is_forbidden_from_the_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('dashboard'))->assertForbidden();
    }

    public function test_user_with_permission_can_access_route_and_user_without_permission_is_forbidden(): void
    {
        $allowed = User::factory()->create();
        $allowed->assignRole($this->roleWithPermissions('pengguna_viewer', ['users.view']));

        $denied = User::factory()->create();
        $denied->assignRole($this->roleWithPermissions('dashboard_only', ['dashboard.view']));

        $this->actingAs($allowed)->get(route('users.index'))->assertOk();
        $this->actingAs($denied)->get(route('users.index'))->assertForbidden();
    }

    public function test_permission_cache_is_refreshed_after_role_permission_changes(): void
    {
        $user = User::factory()->create();
        $role = $this->roleWithPermissions('cache_test', ['dashboard.view']);
        $user->assignRole($role);

        $this->assertFalse($user->can('users.view'));

        /** @var User $actor */
        $actor = User::factory()->withRole(UserRole::Superadmin)->create();

        app(RoleManagementService::class)->updatePermissions(
            $role,
            ['dashboard.view', 'users.view'],
            $actor,
            Request::create('/roles/'.$role->id.'/permissions', 'PUT'),
        );

        $this->assertTrue($user->fresh()->can('users.view'));
    }

    /**
     * @param  list<string>  $permissions
     */
    private function roleWithPermissions(string $name, array $permissions): Role
    {
        $role = Role::create(['name' => $name, 'guard_name' => 'web']);
        $role->syncPermissions($permissions);

        return $role;
    }
}
