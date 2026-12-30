<?php

namespace App\Modules\PhysicalCertificationAdministration\Models;

use App\Models\User;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PhysicalDocumentChecklistItem extends ModuleModel
{
    protected $fillable = [
        'physical_document_checklist_id', 'category', 'label', 'description',
        'is_required', 'is_completed', 'physical_document_record_id', 'sort_order',
        'notes', 'completed_by', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'is_completed' => 'boolean',
            'sort_order' => 'integer',
            'completed_at' => 'datetime',
        ];
    }

    public function checklist(): BelongsTo
    {
        return $this->belongsTo(PhysicalDocumentChecklist::class, 'physical_document_checklist_id');
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(PhysicalDocumentRecord::class, 'physical_document_record_id');
    }

    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }
}
