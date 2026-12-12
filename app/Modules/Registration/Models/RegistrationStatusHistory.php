<?php

namespace App\Modules\Registration\Models;

use App\Enums\RegistrationStatus;
use App\Models\User;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegistrationStatusHistory extends ModuleModel
{
    protected $fillable = [
        'registration_id',
        'from_status',
        'to_status',
        'notes',
        'changed_by',
    ];

    protected function casts(): array
    {
        return [
            'from_status' => RegistrationStatus::class,
            'to_status' => RegistrationStatus::class,
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
