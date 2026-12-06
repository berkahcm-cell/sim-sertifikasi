<?php

namespace Tests\Feature\Rbac;

use App\Enums\UserRole;
use App\Models\User;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Services\UserManagementService;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserRoleAssignmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_role_change_requires_users_assign_role_permission(): void
    {
        $editorRole = Role::create(['name' => 'user_editor', 'guard_name' => 'web']);
        $editorRole->syncPermissions(['users.view', 'users.update']);

        $editor = User::factory()->create();
        $editor->assignRole($editorRole);

        $target = User::factory()->withRole(UserRole::Asesi)->create();

        $this->actingAs($editor)
            ->put(route('users.update', $target), [
                'name' => $target->name,
                'email' => $target->email,
                'role' => UserRole::Asesor->value,
            ])
            ->assertSessionHasErrors('role');

        $this->assertTrue($target->fresh()->hasRole(UserRole::Asesi->value));
    }

    public function test_admin_tuk_requires_a_valid_tuk(): void
    {
        $admin = User::factory()->withRole(UserRole::Superadmin)->create();

        $this->actingAs($admin)
            ->post(route('users.store'), [
                'name' => 'Admin TUK Tanpa TUK',
                'email' => 'tanpa-tuk@example.test',
                'role' => UserRole::AdminTuk->value,
                'password' => 'Secret123!',
                'password_confirmation' => 'Secret123!',
            ])
            ->assertSessionHasErrors('tuk_id');
    }

    public function test_admin_mitra_must_be_linked_to_an_existing_mitra(): void
    {
        $admin = User::factory()->withRole(UserRole::Superadmin)->create();
        $mitra = Mitra::factory()->create();

        $this->actingAs($admin)
            ->post(route('users.store'), [
                'name' => 'Admin Mitra Valid',
                'email' => 'mitra-valid@example.test',
                'role' => UserRole::AdminMitra->value,
                'mitra_id' => $mitra->id,
                'password' => 'Secret123!',
                'password_confirmation' => 'Secret123!',
            ])
            ->assertRedirect();

        $user = User::query()->where('email', 'mitra-valid@example.test')->firstOrFail();
        $this->assertSame($mitra->id, $user->mitra_id);
        $this->assertTrue($user->hasRole(UserRole::AdminMitra->value));
    }

    public function test_last_active_superadmin_cannot_be_demoted_by_the_service(): void
    {
        $inactiveActor = User::factory()->inactive()->withRole(UserRole::Superadmin)->create();
        $target = User::factory()->withRole(UserRole::Superadmin)->create();

        $this->expectException(ValidationException::class);

        app(UserManagementService::class)->update(
            $target,
            [
                'name' => $target->name,
                'email' => $target->email,
                'role' => UserRole::Asesi->value,
            ],
            $inactiveActor,
            Request::create('/users/'.$target->id, 'PUT'),
        );
    }

    public function test_tuk_must_belong_to_the_selected_mitra(): void
    {
        $admin = User::factory()->withRole(UserRole::Superadmin)->create();
        $mitra = Mitra::factory()->create();
        $otherMitra = Mitra::factory()->create();
        $tuk = Tuk::factory()->create(['mitra_id' => $otherMitra->id]);

        $this->actingAs($admin)
            ->post(route('users.store'), [
                'name' => 'Admin TUK Salah Mitra',
                'email' => 'salah-mitra@example.test',
                'role' => UserRole::AdminTuk->value,
                'mitra_id' => $mitra->id,
                'tuk_id' => $tuk->id,
                'password' => 'Secret123!',
                'password_confirmation' => 'Secret123!',
            ])
            ->assertSessionHasErrors('tuk_id');
    }
}
