<?php

namespace App\Modules\SchemeManagement\Models;

use App\Enums\CompetencyUnitStatus;
use App\Models\AuditLog;
use App\Models\User;
use App\Modules\Assessment\Models\AssessmentItem;
use App\Modules\Assessment\Models\AssessmentResult;
use App\Modules\Registration\Models\Apl02Answer;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CompetencyUnit extends ModuleModel
{
    use SoftDeletes;

    protected $fillable = [
        'scheme_id',
        'code',
        'title',
        'description',
        'standard_reference',
        'standard_version',
        'assessment_reference',
        'sort_order',
        'status',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'status' => CompetencyUnitStatus::class,
            'is_active' => 'boolean',
        ];
    }

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(Scheme::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function elements(): HasMany
    {
        return $this->hasMany(CompetencyElement::class)->orderBy('sort_order')->orderBy('id');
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

    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'entity');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', CompetencyUnitStatus::Active->value);
    }

    public function scopeStatus(Builder $query, CompetencyUnitStatus|string $status): Builder
    {
        return $query->where('status', $status instanceof CompetencyUnitStatus ? $status->value : $status);
    }

    public function scopeForScheme(Builder $query, int $schemeId): Builder
    {
        return $query->where('scheme_id', $schemeId);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term): void {
            $query->where('code', 'ilike', "%{$term}%")
                ->orWhere('title', 'ilike', "%{$term}%")
                ->orWhere('description', 'ilike', "%{$term}%")
                ->orWhere('standard_reference', 'ilike', "%{$term}%");
        });
    }

    public function isOperational(): bool
    {
        return $this->status === CompetencyUnitStatus::Active;
    }

    /**
     * Unit yang sudah dipakai dalam asesmen atau APL-02 tidak boleh dihapus
     * permanen. Arsipkan melalui soft delete hanya bila tidak ada referensi.
     */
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
