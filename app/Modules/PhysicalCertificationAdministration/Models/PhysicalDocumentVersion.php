<?php

namespace App\Modules\PhysicalCertificationAdministration\Models;

use App\Models\User;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PhysicalDocumentVersion extends ModuleModel
{
    protected $fillable = [
        'physical_document_record_id', 'version', 'status', 'document_number',
        'content', 'snapshot_hash', 'revision_reason', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'content' => 'array',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(PhysicalDocumentRecord::class, 'physical_document_record_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
