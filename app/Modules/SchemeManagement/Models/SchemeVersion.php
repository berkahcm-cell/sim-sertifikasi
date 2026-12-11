<?php

namespace App\Modules\SchemeManagement\Models;

use App\Models\User;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchemeVersion extends ModuleModel
{
    protected $fillable = [
        'scheme_id',
        'version',
        'code',
        'name',
        'type',
        'description',
        'requirements',
        'document_number',
        'effective_from',
        'effective_until',
        'review_date',
        'change_reason',
        'is_current',
        'created_by',
        'published_at',
        'superseded_at',
    ];

    protected function casts(): array
    {
        return [
            'effective_from' => 'date',
            'effective_until' => 'date',
            'review_date' => 'date',
            'is_current' => 'boolean',
            'published_at' => 'datetime',
            'superseded_at' => 'datetime',
        ];
    }

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(Scheme::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeCurrent(Builder $query): Builder
    {
        return $query->where('is_current', true);
    }

    /**
     * Snapshot konten skema untuk kebutuhan riwayat/audit.
     *
     * @return array<string, mixed>
     */
    public function snapshot(): array
    {
        return [
            'version' => $this->version,
            'code' => $this->code,
            'name' => $this->name,
            'type' => $this->type,
            'description' => $this->description,
            'requirements' => $this->requirements,
            'document_number' => $this->document_number,
            'effective_from' => $this->effective_from?->format('Y-m-d'),
            'effective_until' => $this->effective_until?->format('Y-m-d'),
            'review_date' => $this->review_date?->format('Y-m-d'),
        ];
    }
}
