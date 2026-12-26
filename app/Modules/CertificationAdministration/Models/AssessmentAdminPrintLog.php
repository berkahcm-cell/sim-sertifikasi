<?php

namespace App\Modules\CertificationAdministration\Models;

use App\Models\User;
use App\Modules\CertificationAdministration\Support\DocumentType;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Models\Assessor;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentAdminPrintLog extends ModuleModel
{
    public $timestamps = false;

    protected $fillable = [
        'document_type',
        'document_number',
        'assessment_admin_document_id',
        'assessment_schedule_id',
        'registration_id',
        'applicant_id',
        'tuk_id',
        'scheme_id',
        'assessor_id',
        'printed_by',
        'action',
        'format',
        'ip_address',
        'user_agent',
        'notes',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(AssessmentAdminDocument::class, 'assessment_admin_document_id');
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

    public function assessor(): BelongsTo
    {
        return $this->belongsTo(Assessor::class);
    }

    public function printer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'printed_by');
    }

    public function type(): ?DocumentType
    {
        return DocumentType::tryFrom((string) $this->document_type);
    }

    public function scopeForType(Builder $query, string $type): Builder
    {
        return $query->where('document_type', $type);
    }
}
