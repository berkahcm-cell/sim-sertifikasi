<?php

namespace App\Modules\Applicants\Models;

use App\Enums\ApplicantIdentityChangeStatus;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicantIdentityChangeRequest extends ModuleModel
{
    protected $fillable = [
        'applicant_id',
        'requested_by',
        'old_values',
        'new_values',
        'status',
        'reason',
        'review_notes',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'status' => ApplicantIdentityChangeStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
