<?php

namespace App\Modules\Notification\Models;

use App\Enums\NotificationStatus;
use App\Models\User;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Notification extends ModuleModel
{
    protected $fillable = [
        'user_id',
        'notifiable_type',
        'notifiable_id',
        'type',
        'event_key',
        'category',
        'title',
        'message',
        'url',
        'channel',
        'email_status',
        'status',
        'read_at',
        'sent_at',
        'data',
    ];

    protected function casts(): array
    {
        return [
            'status' => NotificationStatus::class,
            'read_at' => 'datetime',
            'sent_at' => 'datetime',
            'data' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function notifiable(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    public function scopeForUser(Builder $query, User|int $user): Builder
    {
        return $query->where('user_id', $user instanceof User ? $user->getKey() : $user);
    }

    public function isUnread(): bool
    {
        return $this->read_at === null;
    }

    public function markAsRead(): void
    {
        if ($this->read_at === null) {
            $this->forceFill([
                'read_at' => now(),
                'status' => NotificationStatus::Read,
            ])->save();
        }
    }
}
