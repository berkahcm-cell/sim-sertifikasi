<?php

namespace App\Modules\Notification\Models;

use App\Enums\NotificationStatus;
use App\Models\User;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Notification extends ModuleModel
{
    protected $fillable = [
        'user_id',
        'notifiable_type',
        'notifiable_id',
        'type',
        'title',
        'message',
        'channel',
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
}
