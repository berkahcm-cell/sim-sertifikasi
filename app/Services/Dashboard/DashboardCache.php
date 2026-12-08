<?php

namespace App\Services\Dashboard;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Role-aware dashboard cache.
 *
 * Every key carries the role, tenant scope, validated range and a global data
 * version. A cache entry therefore can never be reused by another mitra, TUK,
 * asesor or asesi. The version is bumped whenever a dashboard source model is
 * written so stale statistics disappear immediately.
 */
class DashboardCache
{
    public function remember(
        string $scope,
        DateRange $range,
        string $dashboard,
        Closure $callback,
    ): mixed {
        $version = (int) Cache::get($this->versionKey(), 1);
        $ttl = (int) config('sim_serti.dashboard_cache_ttl', 300);

        $key = sprintf(
            'dashboard:%s:%s:%s:%s:%s:v%d',
            $scope,
            $dashboard,
            $range->key,
            $range->from->format('YmdHis'),
            $range->to->format('YmdHis'),
            $version,
        );

        return Cache::remember($key, now()->addSeconds(max($ttl, 1)), $callback);
    }

    public function touch(): void
    {
        $version = (int) Cache::get($this->versionKey(), 1);

        Cache::forever($this->versionKey(), $version + 1);
    }

    private function versionKey(): string
    {
        return 'dashboard:data-version';
    }
}
