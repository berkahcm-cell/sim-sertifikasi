<?php

namespace App\Modules\PhysicalCertificationAdministration\Models;

use App\Models\User;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PhysicalDocumentTemplate extends ModuleModel
{
    protected $fillable = [
        'category', 'name', 'code', 'document_type', 'version', 'effective_date',
        'is_active', 'source_reference', 'kind', 'file_path', 'original_name',
        'mime_type', 'file_size', 'checksum', 'change_history', 'created_by',
        'reviewed_by', 'approved_at', 'is_locked',
    ];

    protected function casts(): array
    {
        return [
            'effective_date' => 'date',
            'is_active' => 'boolean',
            'file_size' => 'integer',
            'change_history' => 'array',
            'approved_at' => 'datetime',
            'is_locked' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeForType(Builder $query, string $documentType): Builder
    {
        return $query->where(fn (Builder $q) => $q->where('document_type', $documentType)->orWhereNull('document_type'));
    }

    public function isOfficial(): bool
    {
        return $this->kind === 'official_bnsp';
    }
}
