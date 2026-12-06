<?php

namespace App\Modules\Certification\Models;

use App\Enums\DecisionStatus;
use App\Models\User;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Registration\Models\Registration;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CertificationDecision extends ModuleModel
{
    protected $fillable = [
        'registration_id',
        'assessment_id',
        'decision_number',
        'status',
        'decided_by',
        'decided_by_name',
        'decided_at',
        'effective_date',
        'expiry_date',
        'notes',
        'revoked_at',
        'revocation_reason',
    ];

    protected function casts(): array
    {
        return [
            'status' => DecisionStatus::class,
            'decided_at' => 'datetime',
            'effective_date' => 'date',
            'expiry_date' => 'date',
            'revoked_at' => 'datetime',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function certificate(): HasOne
    {
        return $this->hasOne(Certificate::class);
    }

    public function scopeCompetent(Builder $query): Builder
    {
        return $query->where('status', DecisionStatus::Competent->value);
    }
}
