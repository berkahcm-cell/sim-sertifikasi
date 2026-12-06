<?php

namespace Tests\Feature\Rbac;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\Rbac\PermissionCatalog;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('roles.index'))->assertRedirect(route('login'));
        $this->get(route('permissions.index'))->assertRedirect(route('login'));
    }

    public function test_asesi_cannot_access_role_or_permission_management(): void
    {
        $asesi = User::factory()->withRole(UserRole::Asesi)->create();

        $this->actingAs($asesi)->get(route('roles.index'))->assertForbidden();
        $this->actingAs($asesi)->get(route('permissions.index'))->assertForbidden();
    }

    public function test_admin_lsp_can_view_roles_and_permissions_but_cannot_modify_them(): void
    {
        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();
        $asesiRole = Role::findByName(UserRole::Asesi->value, 'web');

        $this->actingAs($admin)->get(route('roles.index'))->assertOk()->assertSee('Daftar Role');
        $this->actingAs($admin)->get(route('permissions.index'))->assertOk()->assertSee('Daftar Permission');
        $this->actingAs($admin)->get(route('roles.show', $asesiRole))->assertOk();

        $this->actingAs($admin)->get(route('roles.edit', $asesiRole))->assertForbidden();
        $this->actingAs($admin)->get(route('roles.permissions.edit', $asesiRole))->assertForbidden();
        $this->actingAs($admin)->get(route('roles.create'))->assertForbidden();
    }

    public function test_superadmin_can_create_update_and_delete_a_custom_role_with_audit_trail(): void
    {
        $admin = User::factory()->withRole(UserRole::Superadmin)->create();

        $this->actingAs($admin)
            ->post(route('roles.store'), ['name' => 'koordinator_asesmen'])
            ->assertRedirect();

        $role = Role::findByName('koordinator_asesmen', 'web');
        $this->assertNotNull($role);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'role.created',
            'entity_id' => $role->id,
        ]);

        $this->actingAs($admin)
            ->put(route('roles.update', $role), ['name' => 'koordinator_asesmen_baru'])
            ->assertRedirect(route('roles.show', $role));

        $this->assertSame('koordinator_asesmen_baru', $role->fresh()->name);

        $this->actingAs($admin)
            ->delete(route('roles.destroy', $role))
            ->assertRedirect(route('roles.index'));

        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'role.deleted']);
    }

    public function test_core_role_cannot_be_renamed_or_deleted(): void
    {
        $admin = User::factory()->withRole(UserRole::Superadmin)->create();
        $asesiRole = Role::findByName(UserRole::Asesi->value, 'web');

        $this->actingAs($admin)
            ->put(route('roles.update', $asesiRole), ['name' => 'asesi_baru'])
            ->assertSessionHasErrors('name');

        $this->assertSame(UserRole::Asesi->value, $asesiRole->fresh()->name);

        $this->actingAs($admin)
            ->from(route('roles.show', $asesiRole))
            ->delete(route('roles.destroy', $asesiRole))
            ->assertRedirect(route('roles.show', $asesiRole))
            ->assertSessionHasErrors('role');

        $this->assertDatabaseHas('roles', ['id' => $asesiRole->id]);
    }

    public function test_role_with_users_cannot_be_deleted(): void
    {
        $admin = User::factory()->withRole(UserRole::Superadmin)->create();
        $role = Role::create(['name' => 'role_sementara', 'guard_name' => 'web']);
        $member = User::factory()->create();
        $member->assignRole($role);

        $this->actingAs($admin)
            ->from(route('roles.show', $role))
            ->delete(route('roles.destroy', $role))
            ->assertSessionHasErrors('role');

        $this->assertDatabaseHas('roles', ['id' => $role->id]);
    }

    public function test_superadmin_can_update_role_permissions_and_changes_are_audited(): void
    {
        $admin = User::factory()->withRole(UserRole::Superadmin)->create();
        $role = Role::findByName(UserRole::Asesi->value, 'web');

        $this->actingAs($admin)
            ->put(route('roles.permissions.update', $role), [
                'permissions' => ['dashboard.view', 'schemes.view'],
            ])
            ->assertRedirect(route('roles.show', $role));

        $this->assertEqualsCanonicalizing(
            ['dashboard.view', 'schemes.view'],
            $role->fresh()->permissions()->pluck('name')->all(),
        );

        $log = AuditLog::query()->where('action', 'role.permissions.updated')->latest('id')->firstOrFail();
        $this->assertContains('dashboard.view', $log->new_values['permissions']);
    }

    public function test_superadmin_role_always_retains_the_entire_permission_catalog(): void
    {
        $admin = User::factory()->withRole(UserRole::Superadmin)->create();
        $superadminRole = Role::findByName(UserRole::Superadmin->value, 'web');

        $this->actingAs($admin)
            ->put(route('roles.permissions.update', $superadminRole), ['permissions' => []])
            ->assertRedirect(route('roles.show', $superadminRole));

        $this->assertCount(
            count(PermissionCatalog::all()),
            $superadminRole->fresh()->permissions,
        );
    }

    public function test_permission_page_groups_permissions_by_module_and_filters(): void
    {
        $admin = User::factory()->withRole(UserRole::Superadmin)->create();

        $this->actingAs($admin)
            ->get(route('permissions.index', ['module' => 'registrations']))
            ->assertOk()
            ->assertSee('Pendaftaran')
            ->assertSee('registrations.verify')
            ->assertDontSee('dashboard.view');
    }
}
