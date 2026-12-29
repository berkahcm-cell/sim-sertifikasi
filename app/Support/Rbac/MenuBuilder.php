<?php

namespace App\Support\Rbac;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\Navigation\ModuleRegistry;
use Illuminate\Support\Facades\Route;

class MenuBuilder
{
    public function __construct(
        private readonly ModuleRegistry $registry,
    ) {}

    /**
     * Build the sidebar menu for a user from the central module registry.
     *
     * Item permission and route availability are already enforced by the
     * registry, so the sidebar, dashboard cards, group pages, and module
     * search always expose the same set of accessible modules.
     *
     * @return array<int, array{label: string, icon?: string|null, slug?: string, items: array<int, array<string, mixed>>}>
     */
    public function for(User $user): array
    {
        $role = $user->preferredRole();

        $sections = [
            [
                'label' => 'MENU UTAMA',
                'icon' => null,
                'slug' => 'menu-utama',
                'items' => [
                    $this->item($this->dashboardLabel($role), 'bi-speedometer2', 'dashboard', 'dashboard.view', 'dashboard'),
                    $this->item('Profil Saya', 'bi-person-circle', 'profile.show', null, 'profile.*'),
                    $this->item('Notifikasi', 'bi-bell', 'notifications.index', 'notifications.view', 'notifications.*'),
                ],
            ],
        ];

        foreach ($this->registry->groupsFor($user, true) as $group) {
            $items = [];

            foreach ($group['items'] as $item) {
                $items[] = [
                    'label' => $item['label'],
                    'icon' => $item['icon'],
                    'url' => $item['url'] ?? '#',
                    'active' => $item['active'],
                    'permission' => null,
                    'disabled' => (bool) $item['disabled'],
                    'badge' => $item['disabled'] ? ($item['status_label'] ?? 'Dalam Pengembangan') : null,
                    'description' => $item['description'] ?? null,
                ];
            }

            if ($items !== []) {
                $sections[] = [
                    'label' => $group['label'],
                    'icon' => $group['icon'],
                    'slug' => $group['slug'],
                    'items' => $items,
                ];
            }
        }

        return array_values(array_filter(
            $sections,
            static fn (array $section): bool => $section['items'] !== [],
        ));
    }

    /**
     * @return array<string, mixed>
     */
    private function item(
        string $label,
        string $icon,
        ?string $routeName,
        ?string $permission,
        ?string $active = null,
    ): array {
        $available = $routeName !== null && Route::has($routeName);

        return [
            'label' => $label,
            'icon' => $icon,
            'url' => $available ? route($routeName) : '#',
            'active' => $active,
            'permission' => $permission,
            'disabled' => ! $available,
            'badge' => $available ? null : 'Dalam Pengembangan',
        ];
    }

    private function dashboardLabel(?UserRole $role): string
    {
        return match ($role) {
            UserRole::Direktur => 'Dashboard Eksekutif',
            UserRole::AdminMitra => 'Dashboard Mitra',
            UserRole::AdminTuk => 'Dashboard TUK',
            UserRole::Asesor => 'Dashboard Asesor',
            UserRole::Asesi => 'Dashboard Asesi',
            default => 'Dashboard',
        };
    }
}
