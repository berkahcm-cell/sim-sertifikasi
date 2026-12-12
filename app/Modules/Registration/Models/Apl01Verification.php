<?php

namespace App\Modules\Registration\Models;

use App\Enums\FormStatus;
use App\Models\User;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Apl01Verification extends ModuleModel
{
    protected $fillable = [
        'apl01_form_id',
        'reviewer_id',
        'verification_status',
        'notes',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'verification_status' => FormStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(Apl01Form::class, 'apl01_form_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
