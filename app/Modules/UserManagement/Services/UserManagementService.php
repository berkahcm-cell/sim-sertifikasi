<?php

namespace App\Modules\UserManagement\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UserManagementService
{
    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor, Request $request): User
    {
        $role = UserRole::from($data['role']);

        $this->guardRoleAssignment($actor, $role, false);

        return DB::transaction(function () use ($data, $actor, $role, $request): User {
            $user = User::create([
                'name' => $data['name'],
                'username' => $data['username'] ?? null,
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
                'mitra_id' => $data['mitra_id'] ?? null,
                'tuk_id' => $data['tuk_id'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? true),
                'email_verified_at' => now(),
            ]);

            $user->syncRoles([$role->value]);

            $this->audit->record(
                $actor,
                'user.created',
                $user,
                null,
                $this->auditValues($user->fresh()),
                "Pengguna {$user->name} dibuat dengan role {$role->label()}.",
                $request,
            );

            return $user;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $user, array $data, User $actor, Request $request): User
    {
        $role = UserRole::from($data['role']);
        $oldRole = $user->preferredRole();
        $oldValues = $this->auditValues($user);

        $roleChanged = $oldRole !== $role;

        if ($user->isSuperadmin() && ! $actor->isSuperadmin()) {
            throw ValidationException::withMessages([
                'role' => 'Akun Superadmin hanya dapat dikelola oleh Superadmin.',
            ]);
        }

        $this->guardRoleAssignment($actor, $role, $roleChanged);

        if ($oldRole === UserRole::Superadmin
            && $role !== UserRole::Superadmin
            && $user->is_active
            && $this->activeSuperadminCount($user) <= 0) {
            throw ValidationException::withMessages([
                'role' => 'Superadmin aktif terakhir tidak boleh diubah ke role lain tanpa pengganti yang aman.',
            ]);
        }

        return DB::transaction(function () use ($user, $data, $actor, $role, $oldRole, $oldValues, $request): User {
            $user->fill([
                'name' => $data['name'],
                'username' => $data['username'] ?? null,
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'mitra_id' => $data['mitra_id'] ?? null,
                'tuk_id' => $data['tuk_id'] ?? null,
            ]);

            if (! empty($data['password'])) {
                $user->password = $data['password'];
            }

            $emailChanged = $user->isDirty('email');

            if ($emailChanged) {
                $user->email_verified_at = null;
            }

            $user->save();
            $user->syncRoles([$role->value]);

            $summary = "Pengguna {$user->name} diperbarui.";

            if ($oldRole !== $role) {
                $summary .= " Role diubah dari '{$oldRole?->label()}' menjadi '{$role->label()}'.";
            }

            $this->audit->record(
                $actor,
                'user.updated',
                $user,
                $oldValues,
                $this->auditValues($user->fresh()),
                $summary,
                $request,
            );

            return $user;
        });
    }

    /**
     * Toggle or explicitly set the active state with safety guards.
     */
    public function setActive(User $user, bool $active, User $actor, Request $request): User
    {
        if ($user->is($actor) && ! $active) {
            throw ValidationException::withMessages([
                'is_active' => 'Anda tidak dapat menonaktifkan akun sendiri.',
            ]);
        }

        if (! $active && $user->hasRole(UserRole::Superadmin->value)
            && $this->activeSuperadminCount($user) <= 0) {
            throw ValidationException::withMessages([
                'is_active' => 'Superadmin aktif terakhir tidak boleh dinonaktifkan tanpa pengganti yang aman.',
            ]);
        }

        $old = $user->is_active;
        $user->forceFill(['is_active' => $active])->save();

        $this->audit->record(
            $actor,
            $active ? 'user.activated' : 'user.deactivated',
            $user,
            ['is_active' => $old],
            ['is_active' => $active],
            sprintf(
                'Pengguna %s %s.',
                $user->name,
                $active ? 'diaktifkan' : 'dinonaktifkan',
            ),
            $request,
        );

        return $user;
    }

    private function guardRoleAssignment(User $actor, UserRole $role, bool $roleChanged): void
    {
        if ($roleChanged && ! $actor->can('users.assign_role')) {
            throw ValidationException::withMessages([
                'role' => 'Anda tidak memiliki kewenangan mengubah role pengguna.',
            ]);
        }

        if ($role === UserRole::Superadmin && ! $actor->isSuperadmin()) {
            throw ValidationException::withMessages([
                'role' => 'Hanya Superadmin yang boleh memberikan role Superadmin.',
            ]);
        }
    }

    public function activeSuperadminCount(?User $excluding = null): int
    {
        return User::query()
            ->active()
            ->role(UserRole::Superadmin->value)
            ->when($excluding, fn ($query) => $query->whereKeyNot($excluding->getKey()))
            ->count();
    }

    /**
     * @return array<string, mixed>
     */
    private function auditValues(User $user): array
    {
        return [
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->preferredRole()?->value,
            'mitra_id' => $user->mitra_id,
            'tuk_id' => $user->tuk_id,
            'is_active' => $user->is_active,
        ];
    }
}
