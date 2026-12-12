<?php

namespace App\Modules\Registration\Models;

use App\Enums\Apl02Status;
use App\Models\AuditLog;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\SchemeManagement\Models\CompetencyUnit;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\SchemeManagement\Models\SchemeVersion;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Formulir APL-02 (asesmen mandiri).
 *
 * Status formulir ini terpisah dari pendaftaran, APL-01, asesmen, keputusan,
 * dan sertifikat. Status "accepted" hanya berarti formulir diterima secara
 * administratif, bukan keputusan kompetensi final.
 */
class Apl02Form extends ModuleModel
{
    protected $fillable = [
        'registration_id',
        'applicant_id',
        'apl01_form_id',
        'form_number',
        'scheme_id',
        'scheme_version_id',
        'form_version',
        'status',
        'data',
        'snapshot',
        'started_at',
        'submitted_at',
        'reviewed_at',
        'reviewed_by',
        'review_notes',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => Apl02Status::class,
            'data' => 'array',
            'snapshot' => 'array',
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }

    public function apl01Form(): BelongsTo
    {
        return $this->belongsTo(Apl01Form::class);
    }

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(Scheme::class);
    }

    public function schemeVersion(): BelongsTo
    {
        return $this->belongsTo(SchemeVersion::class, 'scheme_version_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(Apl02Answer::class);
    }

    public function competencyUnits(): HasMany
    {
        return $this->hasMany(CompetencyUnit::class, 'scheme_id', 'scheme_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'entity')->latest('created_at')->latest('id');
    }

    public function scopeWithStatus(Builder $query, Apl02Status|string $status): Builder
    {
        return $query->where('status', $status instanceof Apl02Status ? $status->value : $status);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term): void {
            $query->where('form_number', 'ilike', "%{$term}%")
                ->orWhereHas('registration', fn (Builder $q) => $q->where('registration_number', 'ilike', "%{$term}%"))
                ->orWhereHas('applicant', fn (Builder $q) => $q->where('name', 'ilike', "%{$term}%"));
        });
    }

    public function isEditableByApplicant(): bool
    {
        return $this->status->isEditableByApplicant();
    }

    public function canBeSubmitted(): bool
    {
        return $this->isEditableByApplicant();
    }

    public function displayNumber(): string
    {
        return $this->form_number ?: 'Belum bernomor';
    }

    public function maskedNik(): ?string
    {
        return $this->applicant?->maskedNik();
    }

    /** @return array<string, string> */
    public function selfAssessmentOptions(): array
    {
        return (array) config('sim_serti.apl02_self_assessment_options', ['K' => 'Kompeten', 'BK' => 'Belum Kompeten']);
    }

    public function selfAssessmentLabel(?string $value): string
    {
        if (blank($value)) {
            return '-';
        }

        return $this->selfAssessmentOptions()[$value] ?? $value;
    }

    public function statementText(): string
    {
        return (string) config('sim_serti.apl02_statement');
    }

    public function isSubmitted(): bool
    {
        return $this->status->isSubmitted();
    }
}
