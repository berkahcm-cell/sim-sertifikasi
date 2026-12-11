<?php

namespace App\Modules\SchemeManagement\Models;

use App\Modules\Assessment\Models\AssessmentItem;
use App\Modules\Assessment\Models\AssessmentResult;
use App\Modules\Registration\Models\Apl02Answer;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CompetencyElement extends ModuleModel
{
    use SoftDeletes;

    protected $fillable = [
        'competency_unit_id',
        'code',
        'title',
        'description',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(CompetencyUnit::class, 'competency_unit_id');
    }

    public function performanceCriteria(): HasMany
    {
        return $this->hasMany(PerformanceCriterion::class)->orderBy('sort_order')->orderBy('id');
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

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term): void {
            $query->where('code', 'ilike', "%{$term}%")
                ->orWhere('title', 'ilike', "%{$term}%")
                ->orWhere('description', 'ilike', "%{$term}%");
        });
    }

    public function hasOperationalHistory(): bool
    {
        return $this->assessmentItems()->exists()
            || $this->assessmentResults()->exists()
            || $this->apl02Answers()->exists();
    }

    public function hasReferenceDependencies(): bool
    {
        return $this->instruments()->exists();
    }
}
