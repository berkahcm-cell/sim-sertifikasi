<?php

namespace Tests\Feature\Rbac;

use App\Enums\UserRole;
use App\Support\Rbac\PermissionCatalog;
use App\Support\Rbac\RolePermissionMatrix;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RbacSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_the_seven_core_roles_on_the_web_guard(): void
    {
        $this->seed(RbacSeeder::class);

        $this->assertSame(7, Role::count());

        foreach (UserRole::values() as $role) {
            $this->assertDatabaseHas('roles', ['name' => $role, 'guard_name' => 'web']);
        }
    }

    public function test_seeder_creates_the_full_permission_catalog_without_duplicates(): void
    {
        $this->seed(RbacSeeder::class);
        $this->seed(RbacSeeder::class);

        $expected = PermissionCatalog::all();

        $this->assertSame(count($expected), Permission::count());
        $this->assertSame(count($expected), Permission::query()->distinct()->count('name'));

        foreach ($expected as $permission) {
            $this->assertDatabaseHas('permissions', ['name' => $permission, 'guard_name' => 'web']);
        }
    }

    public function test_role_permission_matrix_is_applied_and_superadmin_has_everything(): void
    {
        $this->seed(RbacSeeder::class);

        foreach (RolePermissionMatrix::all() as $roleName => $permissions) {
            $role = Role::findByName($roleName, 'web');

            $this->assertEqualsCanonicalizing(
                $permissions,
                $role->permissions()->pluck('name')->all(),
                "Matriks permission role {$roleName} tidak sesuai.",
            );
        }

        $this->assertCount(
            count(PermissionCatalog::all()),
            Role::findByName(UserRole::Superadmin->value, 'web')->permissions,
        );
    }

    public function test_seeder_is_idempotent_for_roles(): void
    {
        $this->seed(RbacSeeder::class);
        $this->seed(RbacSeeder::class);

        $this->assertSame(7, Role::count());
        $this->assertSame(1, Role::where('name', UserRole::Superadmin->value)->count());
    }
}
