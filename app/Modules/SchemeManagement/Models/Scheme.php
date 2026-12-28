<?php

namespace App\Modules\SchemeManagement\Models;

use App\Enums\SchemeStatus;
use App\Models\AuditLog;
use App\Models\FileAttachment;
use App\Models\User;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Payments\Models\CertificationFee;
use App\Modules\Registration\Models\Apl01Requirement;
use App\Modules\Registration\Models\Registration;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\UserManagement\Models\Assessor;
use App\Modules\UserManagement\Models\AssessorScheme;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Scheme extends ModuleModel
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'type',
        'description',
        'requirements',
        'document_number',
        'document_path',
        'version',
        'status',
        'effective_from',
        'effective_until',
        'review_date',
        'notes',
        'submitted_at',
        'verified_at',
        'verified_by',
        'published_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'status' => SchemeStatus::class,
            'is_active' => 'boolean',
            'effective_from' => 'date',
            'effective_until' => 'date',
            'review_date' => 'date',
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function competencyUnits(): HasMany
    {
        return $this->hasMany(CompetencyUnit::class);
    }

    public function instruments(): HasMany
    {
        return $this->hasMany(AssessmentInstrument::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function apl01Requirements(): HasMany
    {
        return $this->hasMany(Apl01Requirement::class, 'scheme_id')
            ->orderBy('sequence_number')
            ->orderBy('id');
    }

    public function assessmentSchedules(): HasMany
    {
        return $this->hasMany(AssessmentSchedule::class);
    }

    public function assessorSchemes(): HasMany
    {
        return $this->hasMany(AssessorScheme::class);
    }

    public function assessors(): BelongsToMany
    {
        return $this->belongsToMany(Assessor::class, 'assessor_schemes')
            ->withPivot(['assigned_at', 'expires_at', 'is_active'])
            ->withTimestamps();
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function certificationFees(): HasMany
    {
        return $this->hasMany(CertificationFee::class);
    }

    public function publicCertificationFees(): HasMany
    {
        return $this->certificationFees()
            ->where('is_public', true)
            ->where('status', 'active')
            ->whereDate('effective_from', '<=', now('Asia/Jakarta')->toDateString())
            ->where(function (Builder $query): void {
                $query->whereNull('effective_until')
                    ->orWhereDate('effective_until', '>=', now('Asia/Jakarta')->toDateString());
            })
            ->orderBy('amount');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(SchemeVersion::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function currentVersion(): HasOne
    {
        return $this->hasOne(SchemeVersion::class)->where('is_current', true)->latestOfMany();
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(FileAttachment::class, 'attachable');
    }

    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'entity');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeStatus(Builder $query, SchemeStatus|string $status): Builder
    {
        return $query->where('status', $status instanceof SchemeStatus ? $status->value : $status);
    }

    /**
     * Hanya skema aktif yang sudah dipublikasikan dan belum melewati masa
     * berlaku yang boleh dilihat sebagai skema pendaftaran.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', SchemeStatus::Active->value)
            ->where('is_active', true)
            ->whereNotNull('published_at')
            ->where(function (Builder $query): void {
                $query->whereNull('effective_until')
                    ->orWhereDate('effective_until', '>=', now()->toDateString());
            });
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term): void {
            $query->where('name', 'ilike', "%{$term}%")
                ->orWhere('code', 'ilike', "%{$term}%")
                ->orWhere('document_number', 'ilike', "%{$term}%")
                ->orWhere('description', 'ilike', "%{$term}%");
        });
    }

    /**
     * Skema yang sudah dipakai transaksi historis tidak boleh diubah secara
     * destruktif. Perubahan harus melalui versi baru.
     */
    public function hasOperationalHistory(): bool
    {
        return $this->registrations()->exists()
            || $this->assessmentSchedules()->exists()
            || $this->certificates()->exists();
    }

    public function hasReferenceDependencies(): bool
    {
        return $this->competencyUnits()->exists()
            || $this->instruments()->exists();
    }

    public function isOperational(): bool
    {
        return $this->status === SchemeStatus::Active;
    }

    public function isPublished(): bool
    {
        return $this->isOperational()
            && $this->is_active
            && $this->published_at !== null
            && ($this->effective_until === null || $this->effective_until->isToday() || $this->effective_until->isFuture());
    }
}
