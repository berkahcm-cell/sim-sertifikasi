<?php

namespace App\Modules\UserManagement\Models;

use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessorQualification extends ModuleModel
{
    protected $fillable = [
        'assessor_id',
        'type',
        'name',
        'document_number',
        'issuer',
        'issued_at',
        'expires_at',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'date',
            'expires_at' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function assessor(): BelongsTo
    {
        return $this->belongsTo(Assessor::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function typeLabel(): string
    {
        return config('sim_serti.assessor_qualification_types.'.$this->type, ucfirst($this->type));
    }
}
