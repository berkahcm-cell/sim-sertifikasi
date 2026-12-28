<?php

namespace App\Modules\PublicPortal\Policies;

use App\Models\User;
use App\Modules\PublicPortal\Models\PublicAnnouncement;
use App\Modules\PublicPortal\Models\PublicBanner;
use App\Modules\PublicPortal\Models\PublicFaq;
use App\Modules\PublicPortal\Models\PublicGuide;

/**
 * Otorisasi konten portal publik. Setiap jenis konten memiliki permission
 * pengelolaan tersendiri sehingga Admin LSP dapat diberi kewenangan terpisah.
 */
class PublicContentPolicy
{
    public function viewAny(User $user, mixed $model = null): bool
    {
        return $user->can('public_portal.view');
    }

    public function create(User $user, mixed $model = null): bool
    {
        return $user->can($this->permission('manage', $model));
    }

    public function update(User $user, mixed $model): bool
    {
        return $user->can($this->permission('manage', $model));
    }

    public function delete(User $user, mixed $model): bool
    {
        return $user->can($this->permission('manage', $model));
    }

    public function publish(User $user, mixed $model): bool
    {
        return $user->can($this->permission('manage', $model));
    }

    private function permission(string $action, mixed $model): string
    {
        $class = is_object($model) ? $model::class : (string) $model;

        return match ($class) {
            PublicGuide::class => 'public_portal.manage-guides',
            PublicFaq::class => 'public_portal.manage-faqs',
            PublicAnnouncement::class => 'public_portal.manage-announcements',
            PublicBanner::class => 'public_portal.manage-banners',
            default => 'public_portal.'.$action,
        };
    }
}
