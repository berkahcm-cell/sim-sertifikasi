<?php

namespace App\Modules\Certification\Models;

use App\Enums\AssessorRecommendationStatus;
use App\Enums\CertificationDecisionApprovalStatus;
use App\Enums\CertificationDecisionReviewStatus;
use App\Enums\CertificationDecisionStatus;
use App\Enums\DecisionEligibilityStatus;
use App\Enums\DecisionStatus;
use App\Models\FileAttachment;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Assessment\Models\AssessmentResult;
use App\Modules\CertificationDecisions\Models\CertificationDecisionApproval;
use App\Modules\CertificationDecisions\Models\CertificationDecisionHistory;
use App\Modules\CertificationDecisions\Models\CertificationDecisionReview;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Registration\Models\Registration;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\SchemeManagement\Models\SchemeVersion;
use App\Modules\TUKManagement\Models\Tuk;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use LogicException;

/**
 * Keputusan sertifikasi (Sprint 19; tabel warisan diperluas aditif).
 *
 * Keputusan terpisah dari hasil asesmen K/BK, rekomendasi asesor, dan
 * sertifikat. Kolom warisan `status` (DecisionStatus) disinkronkan dari
 * `decision_status` agar dashboard dan aturan penerbitan sertifikat yang sudah
 * ada tetap kompatibel. Nilai `issued` tidak pernah dipakai di sini.
 */
class CertificationDecision extends ModuleModel
{
    /**
     * Field yang masih boleh berubah pada keputusan final hanya untuk
     * pembukuan koreksi/versi, bukan untuk mengubah isi keputusan.
     *
     * @var list<string>
     */
    private const FINAL_BOOKKEEPING_FIELDS = [
        'is_current',
        'superseded_by_decision_id',
        'updated_by',
        'updated_at',
    ];

    protected $fillable = [
        'registration_id',
        'assessment_id',
        'assessment_result_id',
        'assessment_execution_id',
        'applicant_id',
        'scheme_id',
        'scheme_version_id',
        'mitra_id',
        'tuk_id',
        'assessor_recommendation',
        'decision_number',
        'status',
        'decision_status',
        'decision_notes',
        'decision_reason',
        'notes',
        'assigned_decider_id',
        'assigned_by',
        'assigned_at',
        'approved_by',
        'approved_at',
        'decided_by',
        'decided_by_name',
        'decided_at',
        'effective_date',
        'expiry_date',
        'revoked_at',
        'revocation_reason',
        'version_number',
        'is_current',
        'supersedes_decision_id',
        'superseded_by_decision_id',
        'created_by',
        'updated_by',
        'document_hash',
        'document_generated_at',
        'document_template_version',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'status' => DecisionStatus::class,
            'decision_status' => CertificationDecisionStatus::class,
            'assessor_recommendation' => AssessorRecommendationStatus::class,
            'assigned_at' => 'datetime',
            'approved_at' => 'datetime',
            'decided_at' => 'datetime',
            'effective_date' => 'date',
            'expiry_date' => 'date',
            'revoked_at' => 'datetime',
            'document_generated_at' => 'datetime',
            'version_number' => 'integer',
            'is_current' => 'boolean',
            'metadata' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $decision): void {
            if (! $decision->decision_status instanceof CertificationDecisionStatus) {
                $legacy = $decision->status;
                $decision->decision_status = $legacy instanceof DecisionStatus
                    ? self::mapLegacyStatus($legacy)
                    : CertificationDecisionStatus::Draft;
            }

            $decision->version_number = $decision->version_number ?: 1;
            $decision->is_current = $decision->is_current ?? true;
            $decision->syncLegacyStatus();
        });

        static::saving(function (self $decision): void {
            if ($decision->isDirty('decision_status')) {
                $decision->syncLegacyStatus();
            }
        });

        static::updating(function (self $decision): void {
            $original = $decision->getOriginal('decision_status');
            $originalStatus = $original instanceof CertificationDecisionStatus
                ? $original
                : CertificationDecisionStatus::tryFrom((string) $original);

            if (! $originalStatus?->isFinal()) {
                return;
            }

            $dirty = array_keys($decision->getDirty());
            $forbidden = array_diff($dirty, self::FINAL_BOOKKEEPING_FIELDS);

            if ($forbidden !== []) {
                throw new LogicException(
                    'Keputusan sertifikasi final bersifat immutable. Buat koreksi versi baru untuk mengubah isi keputusan.'
                );
            }
        });

        static::deleting(static function (): void {
            throw new LogicException('Keputusan sertifikasi tidak boleh dihapus. Gunakan pembatalan beralasan.');
        });
    }

    private function syncLegacyStatus(): void
    {
        if ($this->decision_status instanceof CertificationDecisionStatus) {
            $this->attributes['status'] = $this->decision_status->legacyStatus()->value;
        }
    }

    private static function mapLegacyStatus(DecisionStatus $status): CertificationDecisionStatus
    {
        return match ($status) {
            DecisionStatus::Pending => CertificationDecisionStatus::Draft,
            DecisionStatus::Competent => CertificationDecisionStatus::Competent,
            DecisionStatus::NotYetCompetent => CertificationDecisionStatus::NotYetCompetent,
            DecisionStatus::Deferred => CertificationDecisionStatus::Deferred,
            DecisionStatus::Cancelled => CertificationDecisionStatus::Cancelled,
        };
    }

    public function isFinal(): bool
    {
        return $this->decision_status?->isFinal() ?? false;
    }

    public function canBeCorrected(): bool
    {
        return $this->is_current && ($this->decision_status?->canBeCorrected() ?? false);
    }

    public function isCurrentFinalCompetent(): bool
    {
        return $this->is_current && $this->decision_status === CertificationDecisionStatus::Competent;
    }

    public function statusLabel(): string
    {
        return $this->decision_status?->label() ?? $this->status?->label() ?? '-';
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function assessmentResult(): BelongsTo
    {
        return $this->belongsTo(AssessmentResult::class);
    }

    public function assessmentExecution(): BelongsTo
    {
        return $this->belongsTo(Assessment::class, 'assessment_execution_id');
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(Scheme::class);
    }

    public function schemeVersion(): BelongsTo
    {
        return $this->belongsTo(SchemeVersion::class);
    }

    public function mitra(): BelongsTo
    {
        return $this->belongsTo(Mitra::class);
    }

    public function tuk(): BelongsTo
    {
        return $this->belongsTo(Tuk::class);
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function assignedDecider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_decider_id');
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function supersedes(): BelongsTo
    {
        return $this->belongsTo(self::class, 'supersedes_decision_id');
    }

    public function supersededBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'superseded_by_decision_id');
    }

    public function certificate(): HasOne
    {
        return $this->hasOne(Certificate::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(CertificationDecisionReview::class, 'certification_decision_id')
            ->orderByDesc('reviewed_at')
            ->orderByDesc('id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(CertificationDecisionHistory::class, 'certification_decision_id')
            ->orderByDesc('changed_at')
            ->orderByDesc('id');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(CertificationDecisionApproval::class, 'certification_decision_id')
            ->orderByDesc('approved_at')
            ->orderByDesc('id');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(FileAttachment::class, 'attachable')
            ->orderByDesc('id');
    }

    public function scopeCompetent(Builder $query): Builder
    {
        return $query->where('status', DecisionStatus::Competent->value);
    }

    public function scopeCurrent(Builder $query): Builder
    {
        return $query->where('is_current', true);
    }

    public function scopeFinalCompetent(Builder $query): Builder
    {
        return $query->where('is_current', true)
            ->where('decision_status', CertificationDecisionStatus::Competent->value);
    }

    public function scopeForRegistration(Builder $query, int $registrationId): Builder
    {
        return $query->where('registration_id', $registrationId);
    }

    /**
     * Label status review terakhir untuk tampilan.
     */
    public function latestReviewStatusLabel(): string
    {
        $review = $this->reviews->first();

        return $review?->review_status?->label() ?? CertificationDecisionReviewStatus::Pending->label();
    }

    /**
     * Status approval terbaru untuk tampilan.
     */
    public function latestApprovalStatusLabel(): string
    {
        $approval = $this->approvals->first();

        return $approval?->approval_status?->label() ?? CertificationDecisionApprovalStatus::Pending->label();
    }

    /**
     * @return array<string, string>
     */
    public static function eligibilityStatusLabels(): array
    {
        $options = [];

        foreach (DecisionEligibilityStatus::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
