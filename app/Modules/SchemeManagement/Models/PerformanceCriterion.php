<?php

namespace App\Modules\SchemeManagement\Models;

use App\Modules\Assessment\Models\AssessmentItem;
use App\Modules\Registration\Models\Apl02Answer;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PerformanceCriterion extends ModuleModel
{
    use SoftDeletes;

    protected $fillable = [
        'competency_element_id',
        'code',
        'description',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function element(): BelongsTo
    {
        return $this->belongsTo(CompetencyElement::class, 'competency_element_id');
    }

    public function apl02Answers(): HasMany
    {
        return $this->hasMany(Apl02Answer::class);
    }

    public function assessmentItems(): HasMany
    {
        return $this->hasMany(AssessmentItem::class);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term): void {
            $query->where('code', 'ilike', "%{$term}%")
                ->orWhere('description', 'ilike', "%{$term}%");
        });
    }

    public function hasOperationalHistory(): bool
    {
        return $this->assessmentItems()->exists()
            || $this->apl02Answers()->exists();
    }
}
