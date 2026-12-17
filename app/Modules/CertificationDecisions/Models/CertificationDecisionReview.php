<?php

namespace App\Modules\CertificationDecisions\Models;

use App\Enums\CertificationDecisionReviewStatus;
use App\Models\User;
use App\Modules\Certification\Models\CertificationDecision;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CertificationDecisionReview extends ModuleModel
{
    protected $fillable = [
        'certification_decision_id',
        'reviewer_id',
        'review_status',
        'review_notes',
        'reviewed_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'review_status' => CertificationDecisionReviewStatus::class,
            'reviewed_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function decision(): BelongsTo
    {
        return $this->belongsTo(CertificationDecision::class, 'certification_decision_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
