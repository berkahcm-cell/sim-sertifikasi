<?php

namespace App\Modules\SchemeManagement\Models;

use App\Modules\Assessment\Models\AssessmentItem;
use App\Modules\Assessment\Models\AssessmentResult;
use App\Modules\Registration\Models\Apl02Answer;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CompetencyUnit extends ModuleModel
{
    protected $fillable = [
        'scheme_id',
        'code',
        'title',
        'description',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(Scheme::class);
    }

    public function elements(): HasMany
    {
        return $this->hasMany(CompetencyElement::class);
    }

    public function instruments(): HasMany
    {
        return $this->hasMany(AssessmentInstrument::class);
    }

    public function assessmentItems(): HasMany
    {
        return $this->hasMany(AssessmentItem::class);
    }

    public function assessmentResults(): HasMany
    {
        return $this->hasMany(AssessmentResult::class);
    }

    public function apl02Answers(): HasMany
    {
        return $this->hasMany(Apl02Answer::class);
    }
}
