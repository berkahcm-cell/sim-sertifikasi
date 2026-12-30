<?php

namespace App\Modules\PhysicalCertificationAdministration\Models;

use App\Models\User;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PhysicalDocumentPrintLog extends ModuleModel
{
    protected $fillable = [
        'physical_document_record_id', 'printed_by', 'user_role', 'tuk_id',
        'assessment_schedule_id', 'document_type', 'document_number', 'version',
        'format', 'purpose', 'copies', 'printed_at', 'ip_hash', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'copies' => 'integer',
            'printed_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(PhysicalDocumentRecord::class, 'physical_document_record_id');
    }

    public function printer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'printed_by');
    }
}
