<?php

namespace App\Modules\AssessmentResults\Models;

use App\Enums\AssessmentResultReviewStatus;
use App\Models\User;
use App\Modules\Assessment\Models\AssessmentResult;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentResultReview extends ModuleModel
{
    protected $fillable = [
        'assessment_result_id',
        'reviewer_id',
        'review_status',
        'review_notes',
        'reviewed_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'review_status' => AssessmentResultReviewStatus::class,
            'reviewed_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function result(): BelongsTo
    {
        return $this->belongsTo(AssessmentResult::class, 'assessment_result_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
