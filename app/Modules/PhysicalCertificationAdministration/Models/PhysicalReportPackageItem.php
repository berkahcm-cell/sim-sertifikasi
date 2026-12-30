<?php

namespace App\Modules\PhysicalCertificationAdministration\Models;

use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PhysicalReportPackageItem extends ModuleModel
{
    protected $fillable = [
        'physical_report_package_id', 'physical_document_record_id', 'document_type',
        'title', 'sort_order', 'include', 'snapshot', 'document_status',
        'document_number', 'version', 'warning',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'include' => 'boolean',
            'snapshot' => 'array',
            'version' => 'integer',
        ];
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(PhysicalReportPackage::class, 'physical_report_package_id');
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(PhysicalDocumentRecord::class, 'physical_document_record_id');
    }
}
