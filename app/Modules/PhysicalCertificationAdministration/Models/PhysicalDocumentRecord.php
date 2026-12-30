<?php

namespace App\Modules\PhysicalCertificationAdministration\Models;

use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\CertificationAdministration\Models\AssessmentAdminDocument;
use App\Modules\PhysicalCertificationAdministration\Support\DocumentStatus;
use App\Modules\PhysicalCertificationAdministration\Support\DocumentType;
use App\Modules\Registration\Models\Registration;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\UserManagement\Models\Assessor;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class PhysicalDocumentRecord extends ModuleModel
{
    /** @var bool izin internal untuk koreksi berversi oleh service tepercaya */
    public bool $allowVersionedCorrection = false;

    protected $fillable = [
        'registry_key', 'document_type', 'document_number', 'title', 'version', 'status',
        'assessment_schedule_id', 'tuk_id', 'scheme_id', 'mitra_id',
        'physical_document_template_id', 'created_by', 'reviewed_by', 'approved_by',
        'finalized_by', 'submitted_at', 'reviewed_at', 'approved_at', 'finalized_at',
        'printed_at', 'archived_at', 'cancelled_at', 'cancel_reason', 'revision_reason',
        'print_count', 'content', 'source_snapshot', 'snapshot_hash', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'print_count' => 'integer',
            'content' => 'array',
            'source_snapshot' => 'array',
            'metadata' => 'array',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'approved_at' => 'datetime',
            'finalized_at' => 'datetime',
            'printed_at' => 'datetime',
            'archived_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $record): void {
            if ($record->isDirty(['content', 'title', 'document_number', 'version', 'snapshot_hash']) && ! $record->allowVersionedCorrection) {
                $originalStatus = DocumentStatus::tryFrom((string) $record->getOriginal('status'));
                if ($originalStatus?->isFinal()) {
                    throw new LogicException('Dokumen final tidak dapat diubah. Gunakan koreksi berversi dengan alasan.');
                }
            }
        });

        static::deleting(function (self $record): void {
            if ($record->statusEnum()?->isFinal()) {
                throw new LogicException('Dokumen final tidak dapat dihapus.');
            }
        });
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(AssessmentSchedule::class, 'assessment_schedule_id');
    }

    public function tuk(): BelongsTo
    {
        return $this->belongsTo(Tuk::class);
    }

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(Scheme::class);
    }

    public function mitra(): BelongsTo
    {
        return $this->belongsTo(Mitra::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(PhysicalDocumentTemplate::class, 'physical_document_template_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(PhysicalDocumentVersion::class, 'physical_document_record_id')->orderByDesc('version');
    }

    public function signatories(): HasMany
    {
        return $this->hasMany(PhysicalDocumentSignatory::class, 'physical_document_record_id')->orderBy('sort_order');
    }

    public function printLogs(): HasMany
    {
        return $this->hasMany(PhysicalDocumentPrintLog::class, 'physical_document_record_id')->orderByDesc('printed_at');
    }

    public function packageItems(): HasMany
    {
        return $this->hasMany(PhysicalReportPackageItem::class, 'physical_document_record_id');
    }

    public function scopeForType(Builder $query, string $documentType): Builder
    {
        return $query->where('document_type', $documentType);
    }

    public function isFinal(): bool
    {
        return (bool) $this->statusEnum()?->isFinal();
    }

    public function statusEnum(): ?DocumentStatus
    {
        return DocumentStatus::tryFrom((string) $this->status);
    }

    public function typeEnum(): ?DocumentType
    {
        return DocumentType::tryFrom((string) $this->document_type);
    }

    public function statusLabel(): string
    {
        return $this->statusEnum()?->label() ?? ucfirst((string) $this->status);
    }

    public function typeLabel(): string
    {
        return $this->typeEnum()?->label() ?? (string) $this->document_type;
    }
}
