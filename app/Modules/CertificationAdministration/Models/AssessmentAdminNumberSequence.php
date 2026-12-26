<?php

namespace App\Modules\CertificationAdministration\Models;

use App\Models\User;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentAdminNumberSequence extends ModuleModel
{
    protected $fillable = [
        'document_type',
        'period',
        'prefix',
        'format',
        'sequence',
        'sequence_length',
        'organization_code',
        'last_generated_at',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'sequence_length' => 'integer',
            'last_generated_at' => 'datetime',
        ];
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeForPeriod(Builder $query, string $documentType, string $period): Builder
    {
        return $query->where('document_type', $documentType)->where('period', $period);
    }
}
