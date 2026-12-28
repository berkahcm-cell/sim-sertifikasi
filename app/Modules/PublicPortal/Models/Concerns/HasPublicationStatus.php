<?php

namespace App\Modules\PublicPortal\Models\Concerns;

use App\Modules\PublicPortal\Enums\PublicationStatus;
use Illuminate\Database\Eloquent\Builder;

trait HasPublicationStatus
{
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->where('status', PublicationStatus::Published->value)
            ->where(function (Builder $query): void {
                $query->whereNull('published_at')
                    ->orWhere('published_at', '<=', now('Asia/Jakarta'));
            });
    }

    public function scopeScheduled(Builder $query): Builder
    {
        return $query->where('status', PublicationStatus::Published->value)
            ->whereNotNull('published_at')
            ->where('published_at', '>', now('Asia/Jakarta'));
    }

    public function isPubliclyVisible(): bool
    {
        return $this->status === PublicationStatus::Published->value
            && ($this->published_at === null || $this->published_at->lte(now('Asia/Jakarta')));
    }

    public function publicationStatus(): PublicationStatus
    {
        if ($this->status === PublicationStatus::Published->value
            && $this->published_at !== null
            && $this->published_at->gt(now('Asia/Jakarta'))) {
            return PublicationStatus::Published;
        }

        return PublicationStatus::tryFrom((string) $this->status) ?? PublicationStatus::Draft;
    }

    public function isScheduledPublication(): bool
    {
        return $this->status === PublicationStatus::Published->value
            && $this->published_at !== null
            && $this->published_at->gt(now('Asia/Jakarta'));
    }

    public function publicationLabel(): string
    {
        if ($this->isScheduledPublication()) {
            return 'Terjadwal';
        }

        return $this->publicationStatus()->label();
    }

    public function publicationBadgeClass(): string
    {
        if ($this->isScheduledPublication()) {
            return 'info';
        }

        return $this->publicationStatus()->badgeClass();
    }
}
