<?php

namespace App\Modules\Assessment\Models;

use App\Enums\RecommendationStatus;
use App\Modules\UserManagement\Models\Assessor;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessorRecommendation extends ModuleModel
{
    protected $fillable = [
        'assessment_id',
        'assessor_id',
        'recommendation',
        'summary',
        'justification',
        'submitted_at',
        'locked_at',
        'version',
    ];

    protected function casts(): array
    {
        return [
            'recommendation' => RecommendationStatus::class,
            'submitted_at' => 'datetime',
            'locked_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function assessor(): BelongsTo
    {
        return $this->belongsTo(Assessor::class);
    }
}
