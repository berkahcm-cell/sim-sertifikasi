<?php

namespace App\Support\Navigation;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

/**
 * Registry terpusat untuk modul dashboard.
 *
 * Konfigurasi dibaca dari config/dashboard_modules.php dan di-cache sebagai
 * array biasa. Visibilitas setiap item ditentukan di backend berdasarkan
 * keberadaan route dan permission Spatie pengguna.
 */
class ModuleRegistry
{
    private const CACHE_KEY = 'sim_serti.dashboard_modules.config.v1';

    /**
     * @return array{groups: array<string, array<string, mixed>>, items: array<string, array<string, mixed>>}
     */
    public function config(): array
    {
        /** @var array{groups: array<string, array<string, mixed>>, items: array<string, array<string, mixed>>} $config */
        $config = Cache::remember(
            self::CACHE_KEY,
            now()->addHour(),
            static fn (): array => config('dashboard_modules', []),
        );

        return $config;
    }

    public function isKnownGroup(string $slug): bool
    {
        return array_key_exists($slug, $this->config()['groups'] ?? []);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function groupDefinition(string $slug): ?array
    {
        return $this->config()['groups'][$slug] ?? null;
    }

    /**
     * Daftar grup yang memiliki minimal satu submodul aktif dan boleh diakses.
     *
     * @return list<array<string, mixed>>
     */
    public function groupsFor(User $user, bool $includeUnavailable = false): array
    {
        $groups = [];

        foreach ($this->config()['groups'] ?? [] as $slug => $definition) {
            $items = $this->itemsForGroup($user, $slug, $includeUnavailable);

            if ($items === []) {
                continue;
            }

            $groups[] = $this->formatGroup($slug, $definition, $items, $includeUnavailable);
        }

        return $groups;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function itemsForGroup(User $user, string $slug, bool $includeUnavailable = false): array
    {
        $items = [];

        foreach ($this->config()['items'] ?? [] as $key => $item) {
            if (($item['group'] ?? null) !== $slug) {
                continue;
            }

            $resolved = $this->resolveItem($user, (string) $key, $item, $includeUnavailable);

            if ($resolved !== null) {
                $items[] = $resolved;
            }
        }

        return $items;
    }

    /**
     * Halaman grup hanya boleh dibuka jika pengguna memiliki minimal satu
     * submodul aktif pada grup tersebut.
     *
     * @return array<string, mixed>|null
     */
    public function groupPageFor(User $user, string $slug): ?array
    {
        $definition = $this->groupDefinition($slug);

        if ($definition === null) {
            return null;
        }

        $allItems = $this->itemsForGroup($user, $slug, true);
        $activeItems = array_values(array_filter($allItems, static fn (array $item): bool => ! $item['disabled']));

        if ($activeItems === []) {
            return null;
        }

        return $this->formatGroup($slug, $definition, $allItems, true, count($activeItems));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function search(User $user, string $term): array
    {
        $needle = mb_strtolower(trim($term));

        if ($needle === '') {
            return [];
        }

        $results = [];

        foreach ($this->config()['groups'] ?? [] as $slug => $definition) {
            $matches = [];

            foreach ($this->itemsForGroup($user, $slug, false) as $item) {
                $haystack = mb_strtolower(implode(' ', [
                    $item['label'],
                    $item['description'],
                    $definition['label'] ?? '',
                    $slug,
                ]));

                if (str_contains($haystack, $needle)) {
                    $matches[] = $item;
                }
            }

            if ($matches !== []) {
                $results[] = $this->formatGroup($slug, $definition, $matches, false, count($matches));
            }
        }

        return $results;
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>|null
     */
    private function resolveItem(User $user, string $key, array $item, bool $includeUnavailable): ?array
    {
        $role = $user->preferredRole()?->value;
        $override = $role !== null ? ($item['role_overrides'][$role] ?? []) : [];

        $routeName = array_key_exists('route', $override) ? $override['route'] : ($item['route'] ?? null);
        $permission = array_key_exists('permission', $override) ? $override['permission'] : ($item['permission'] ?? null);
        $active = array_key_exists('active', $override) ? $override['active'] : ($item['active'] ?? null);

        $available = ($item['available'] ?? true) && is_string($routeName) && Route::has($routeName);

        if (! $this->hasPermission($user, $permission)) {
            return null;
        }

        if (! $available) {
            if (! $includeUnavailable) {
                return null;
            }

            return [
                'key' => $key,
                'label' => (string) ($override['label'] ?? $item['label'] ?? ''),
                'description' => (string) ($override['description'] ?? $item['description'] ?? ''),
                'icon' => (string) ($override['icon'] ?? $item['icon'] ?? 'bi-grid'),
                'url' => null,
                'available' => false,
                'disabled' => true,
                'status_label' => 'Dalam Pengembangan',
                'active' => null,
            ];
        }

        return [
            'key' => $key,
            'label' => (string) ($override['label'] ?? $item['label'] ?? ''),
            'description' => (string) ($override['description'] ?? $item['description'] ?? ''),
            'icon' => (string) ($override['icon'] ?? $item['icon'] ?? 'bi-grid'),
            'url' => route($routeName),
            'available' => true,
            'disabled' => false,
            'status_label' => 'Aktif',
            'active' => $active,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    private function formatGroup(
        string $slug,
        array $definition,
        array $items,
        bool $includeUnavailable,
        ?int $activeCount = null,
    ): array {
        $activeCount ??= count(array_filter($items, static fn (array $item): bool => ! $item['disabled']));
        $url = Route::has('dashboard.modules.show')
            ? route('dashboard.modules.show', ['group' => $slug])
            : null;

        return [
            'slug' => $slug,
            'label' => (string) ($definition['label'] ?? $slug),
            'description' => (string) ($definition['description'] ?? ''),
            'icon' => (string) ($definition['icon'] ?? 'bi-grid'),
            'variant' => (string) ($definition['variant'] ?? 'primary'),
            'url' => $url,
            'items' => array_values(array_filter(
                $items,
                static fn (array $item): bool => $includeUnavailable || ! $item['disabled'],
            )),
            'submodule_count' => $activeCount,
        ];
    }

    private function hasPermission(User $user, string|array|null $permission): bool
    {
        if ($permission === null || $permission === [] || $permission === '') {
            return true;
        }

        if (is_array($permission)) {
            foreach ($permission as $candidate) {
                if (is_string($candidate) && $candidate !== '' && $user->can($candidate)) {
                    return true;
                }
            }

            return false;
        }

        return $user->can($permission);
    }
}
