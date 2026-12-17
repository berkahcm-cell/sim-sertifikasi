<?php

namespace App\Modules\AssessmentResults\Models;

use App\Models\User;
use App\Modules\Assessment\Models\AssessmentResult;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentResultHistory extends ModuleModel
{
    protected $fillable = [
        'assessment_result_id',
        'action',
        'previous_status',
        'new_status',
        'previous_recommendation',
        'new_recommendation',
        'notes',
        'changed_by',
        'changed_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'changed_at' => 'datetime',
        ];
    }

    public function result(): BelongsTo
    {
        return $this->belongsTo(AssessmentResult::class, 'assessment_result_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
