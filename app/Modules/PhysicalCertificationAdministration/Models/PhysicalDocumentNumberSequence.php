<?php

namespace App\Modules\PhysicalCertificationAdministration\Models;

use App\Support\Models\ModuleModel;

class PhysicalDocumentNumberSequence extends ModuleModel
{
    protected $fillable = [
        'document_type', 'period', 'prefix', 'format', 'sequence', 'sequence_length',
        'organization_code', 'last_generated_at', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'sequence_length' => 'integer',
            'last_generated_at' => 'datetime',
        ];
    }
}
