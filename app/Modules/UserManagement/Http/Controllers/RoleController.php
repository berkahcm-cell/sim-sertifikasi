<?php

namespace App\Modules\UserManagement\Http\Controllers;

use App\Enums\UserRole;
use App\Modules\UserManagement\Http\Requests\StoreRoleRequest;
use App\Modules\UserManagement\Http\Requests\UpdateRolePermissionsRequest;
use App\Modules\UserManagement\Http\Requests\UpdateRoleRequest;
use App\Modules\UserManagement\Services\RoleManagementService;
use App\Support\Rbac\PermissionCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function __construct(
        private readonly RoleManagementService $roles,
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $roles = Role::query()
            ->withCount(['permissions', 'users'])
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where('name', 'ilike', "%{$search}%"))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('roles.index', [
            'roles' => $roles,
            'filters' => $filters,
            'coreRoles' => UserRole::values(),
        ]);
    }

    public function create(): View
    {
        return view('roles.create', $this->formData());
    }

    public function store(StoreRoleRequest $request): RedirectResponse
    {
        $role = $this->roles->create($request->validated(), $request->user(), $request);

        return redirect()->route('roles.show', $role)
            ->with('success', 'Role berhasil dibuat.');
    }

    public function show(Role $role): View
    {
        return view('roles.show', [
            'role' => $role,
            'permissionNames' => $this->roles->permissionNames($role),
            'groupedPermissions' => $this->groupedPermissions(),
            'users' => $role->users()->orderBy('name')->paginate(10, ['*'], 'users_page'),
            'isCore' => $this->roles->isCoreRole($role),
            'isSuperadmin' => $role->name === UserRole::Superadmin->value,
        ]);
    }

    public function edit(Role $role): View
    {
        return view('roles.edit', array_merge($this->formData(), [
            'role' => $role,
            'isCore' => $this->roles->isCoreRole($role),
            'isSuperadmin' => $role->name === UserRole::Superadmin->value,
        ]));
    }

    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        $this->roles->update($role, $request->validated(), $request->user(), $request);

        return redirect()->route('roles.show', $role)
            ->with('success', 'Role berhasil diperbarui.');
    }

    public function editPermissions(Role $role): View
    {
        return view('roles.permissions', [
            'role' => $role,
            'permissionNames' => $this->roles->permissionNames($role),
            'groupedPermissions' => $this->groupedPermissions(),
            'isSuperadmin' => $role->name === UserRole::Superadmin->value,
        ]);
    }

    public function updatePermissions(UpdateRolePermissionsRequest $request, Role $role): RedirectResponse
    {
        $this->roles->updatePermissions(
            $role,
            $request->validated()['permissions'] ?? [],
            $request->user(),
            $request,
        );

        return redirect()->route('roles.show', $role)
            ->with('success', 'Hak akses role berhasil diperbarui.');
    }

    public function destroy(Request $request, Role $role): RedirectResponse
    {
        $this->roles->delete($role, $request->user(), $request);

        return redirect()->route('roles.index')
            ->with('success', 'Role berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(): array
    {
        return [
            'groupedPermissions' => $this->groupedPermissions(),
            'permissionTotal' => Permission::query()->where('guard_name', 'web')->count(),
        ];
    }

    /**
     * @return array<string, array{label: string, permissions: array<int, array{name: string, label: string}>}>
     */
    private function groupedPermissions(): array
    {
        $groups = [];

        foreach (PermissionCatalog::groups() as $module => $group) {
            $groups[$module] = [
                'label' => $group['label'],
                'permissions' => [],
            ];

            foreach ($group['permissions'] as $name => $label) {
                $groups[$module]['permissions'][] = [
                    'name' => $name,
                    'label' => $label,
                ];
            }
        }

        return $groups;
    }
}
