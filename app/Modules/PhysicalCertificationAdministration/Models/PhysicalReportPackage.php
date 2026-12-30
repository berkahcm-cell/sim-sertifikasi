<?php

namespace App\Modules\PhysicalCertificationAdministration\Models;

use App\Models\User;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PhysicalReportPackage extends ModuleModel
{
    protected $fillable = [
        'package_number', 'package_type', 'title', 'assessment_schedule_id', 'tuk_id',
        'scheme_id', 'status', 'snapshot', 'warnings', 'file_path', 'original_name',
        'mime_type', 'file_size', 'checksum', 'generated_at', 'finalized_at',
        'finalized_by', 'archived_at', 'created_by', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'warnings' => 'array',
            'file_size' => 'integer',
            'generated_at' => 'datetime',
            'finalized_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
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

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PhysicalReportPackageItem::class, 'physical_report_package_id')->orderBy('sort_order');
    }

    public function isFinal(): bool
    {
        return in_array($this->status, ['final', 'archived'], true);
    }
}
