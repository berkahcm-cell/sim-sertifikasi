<?php

namespace App\Modules\PhysicalCertificationAdministration\Models;

use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PhysicalDocumentSignatory extends ModuleModel
{
    protected $fillable = [
        'physical_document_record_id', 'role_label', 'position', 'name',
        'organization', 'authorization_note', 'is_manual', 'approved_at', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_manual' => 'boolean',
            'approved_at' => 'datetime',
            'sort_order' => 'integer',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(PhysicalDocumentRecord::class, 'physical_document_record_id');
    }
}
