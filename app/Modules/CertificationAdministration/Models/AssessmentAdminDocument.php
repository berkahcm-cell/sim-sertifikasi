<?php

namespace App\Modules\CertificationAdministration\Models;

use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\CertificationAdministration\Support\DocumentStatus;
use App\Modules\Registration\Models\Registration;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Models\Assessor;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentAdminDocument extends ModuleModel
{
    protected $fillable = [
        'registry_key',
        'document_type',
        'document_number',
        'title',
        'version',
        'status',
        'assessment_schedule_id',
        'registration_id',
        'applicant_id',
        'tuk_id',
        'scheme_id',
        'assessor_id',
        'assessment_admin_template_id',
        'created_by',
        'reviewed_by',
        'finalized_by',
        'print_count',
        'first_printed_at',
        'last_printed_at',
        'archived_at',
        'revision_of_id',
        'revision_reason',
        'source_type',
        'source_id',
        'content_hash',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'print_count' => 'integer',
            'first_printed_at' => 'datetime',
            'last_printed_at' => 'datetime',
            'archived_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(AssessmentSchedule::class, 'assessment_schedule_id');
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }

    public function tuk(): BelongsTo
    {
        return $this->belongsTo(Tuk::class);
    }

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(Scheme::class);
    }

    public function assessor(): BelongsTo
    {
        return $this->belongsTo(Assessor::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(AssessmentAdminTemplate::class, 'assessment_admin_template_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    public function revisionOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'revision_of_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(self::class, 'revision_of_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(AssessmentAdminDocumentHistory::class, 'assessment_admin_document_id')
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    public function printLogs(): HasMany
    {
        return $this->hasMany(AssessmentAdminPrintLog::class, 'assessment_admin_document_id')
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    public function scopeForType(Builder $query, string $documentType): Builder
    {
        return $query->where('document_type', $documentType);
    }

    public function isFinal(): bool
    {
        return in_array($this->status, ['final', 'archived'], true);
    }

    public function statusLabel(): string
    {
        return DocumentStatus::tryFrom((string) $this->status)?->label()
            ?? ucfirst((string) $this->status);
    }
}
