<?php

namespace App\Modules\UserManagement\Services;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\Rbac\PermissionCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleManagementService
{
    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor, Request $request): Role
    {
        return DB::transaction(function () use ($data, $actor, $request): Role {
            $role = Role::create([
                'name' => $data['name'],
                'guard_name' => 'web',
            ]);

            $permissions = array_values($data['permissions'] ?? []);
            $role->syncPermissions($permissions);

            $this->flushPermissionCache();

            $this->audit->record(
                $actor,
                'role.created',
                $role,
                null,
                [
                    'name' => $role->name,
                    'permissions' => $this->permissionNames($role),
                ],
                "Role {$role->name} dibuat.",
                $request,
            );

            return $role->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Role $role, array $data, User $actor, Request $request): Role
    {
        $oldValues = [
            'name' => $role->name,
            'permissions' => $this->permissionNames($role),
        ];

        if ($role->name === UserRole::Superadmin->value && $data['name'] !== $role->name) {
            throw ValidationException::withMessages([
                'name' => 'Nama role Superadmin tidak boleh diubah.',
            ]);
        }

        if (in_array($role->name, UserRole::values(), true) && $data['name'] !== $role->name) {
            throw ValidationException::withMessages([
                'name' => 'Role inti tidak boleh diganti namanya. Buat role baru jika memerlukan variasi kewenangan.',
            ]);
        }

        return DB::transaction(function () use ($role, $data, $actor, $request, $oldValues): Role {
            $role->fill(['name' => $data['name']])->save();

            $this->flushPermissionCache();

            $this->audit->record(
                $actor,
                'role.updated',
                $role,
                $oldValues,
                [
                    'name' => $role->name,
                    'permissions' => $this->permissionNames($role),
                ],
                "Role {$role->name} diperbarui.",
                $request,
            );

            return $role->refresh();
        });
    }

    /**
     * Replace the permissions attached to a role.
     *
     * The Superadmin role always keeps the entire catalog so the system can
     * never be left without an all-powerful administrator.
     *
     * @param  list<string>  $permissions
     */
    public function updatePermissions(Role $role, array $permissions, User $actor, Request $request): Role
    {
        $oldValues = ['permissions' => $this->permissionNames($role)];

        if ($role->name === UserRole::Superadmin->value) {
            $permissions = PermissionCatalog::all();
        }

        $permissions = array_values(array_unique($permissions));

        return DB::transaction(function () use ($role, $permissions, $actor, $request, $oldValues): Role {
            $role->syncPermissions($permissions);

            $this->flushPermissionCache();

            $this->audit->record(
                $actor,
                'role.permissions.updated',
                $role,
                $oldValues,
                ['permissions' => $this->permissionNames($role)],
                "Hak akses role {$role->name} diperbarui.",
                $request,
            );

            return $role->refresh();
        });
    }

    public function delete(Role $role, User $actor, Request $request): void
    {
        if (in_array($role->name, UserRole::values(), true)) {
            throw ValidationException::withMessages([
                'role' => 'Role inti sistem tidak boleh dihapus.',
            ]);
        }

        if ($role->users()->exists()) {
            throw ValidationException::withMessages([
                'role' => 'Role masih digunakan oleh pengguna dan tidak boleh dihapus.',
            ]);
        }

        DB::transaction(function () use ($role, $actor, $request): void {
            $oldValues = [
                'name' => $role->name,
                'permissions' => $this->permissionNames($role),
            ];

            $role->syncPermissions([]);
            $role->delete();

            $this->flushPermissionCache();

            $this->audit->record(
                $actor,
                'role.deleted',
                $role,
                $oldValues,
                null,
                "Role {$oldValues['name']} dihapus.",
                $request,
            );
        });
    }

    /**
     * @return list<string>
     */
    public function permissionNames(Role $role): array
    {
        return $role->permissions()
            ->orderBy('name')
            ->pluck('name')
            ->all();
    }

    public function isCoreRole(Role|string $role): bool
    {
        $name = $role instanceof Role ? $role->name : $role;

        return in_array($name, UserRole::values(), true);
    }

    private function flushPermissionCache(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
