<?php

namespace App\Modules\UserManagement\Http\Controllers;

use App\Support\Rbac\PermissionCatalog;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;

class PermissionController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'module' => ['nullable', 'string', 'max:50'],
        ]);

        $permissions = Permission::query()
            ->where('guard_name', 'web')
            ->withCount('roles')
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(fn ($query) => $query
                    ->where('name', 'ilike', "%{$search}%")
                    ->orWhere('guard_name', 'ilike', "%{$search}%"));
            })
            ->orderBy('name')
            ->get();

        $groups = [];

        foreach ($permissions as $permission) {
            $module = PermissionCatalog::groupFor($permission->name);

            if (($filters['module'] ?? null) && $filters['module'] !== $module) {
                continue;
            }

            $groups[$module] ??= [
                'label' => PermissionCatalog::moduleLabel($module),
                'permissions' => [],
            ];

            $groups[$module]['permissions'][] = [
                'model' => $permission,
                'label' => PermissionCatalog::labelFor($permission->name),
                'roles_count' => $permission->roles_count,
            ];
        }

        return view('permissions.index', [
            'groups' => $groups,
            'filters' => $filters,
            'modules' => collect(PermissionCatalog::groups())
                ->map(fn (array $group): string => $group['label'])
                ->all(),
            'moduleKeys' => array_keys(PermissionCatalog::groups()),
            'totalPermissions' => $permissions->count(),
        ]);
    }
}
