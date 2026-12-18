<?php

namespace App\Modules\Applicants\Models;

use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicantIdentityChangeHistory extends ModuleModel
{
    protected $fillable = [
        'applicant_id',
        'identity_change_request_id',
        'action',
        'changed_fields',
        'old_values',
        'new_values',
        'actor_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'changed_fields' => 'array',
            'old_values' => 'array',
            'new_values' => 'array',
        ];
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }

    public function changeRequest(): BelongsTo
    {
        return $this->belongsTo(ApplicantIdentityChangeRequest::class, 'identity_change_request_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
