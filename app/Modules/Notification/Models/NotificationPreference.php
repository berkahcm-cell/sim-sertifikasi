<?php

namespace App\Modules\Notification\Models;

use App\Models\User;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationPreference extends ModuleModel
{
    protected $fillable = [
        'user_id',
        'email_enabled',
        'database_enabled',
        'payment_notifications',
        'certificate_notifications',
        'assessment_notifications',
    ];

    protected function casts(): array
    {
        return [
            'email_enabled' => 'boolean',
            'database_enabled' => 'boolean',
            'payment_notifications' => 'boolean',
            'certificate_notifications' => 'boolean',
            'assessment_notifications' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
