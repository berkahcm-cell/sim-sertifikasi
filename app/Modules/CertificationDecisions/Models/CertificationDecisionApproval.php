<?php

namespace App\Modules\CertificationDecisions\Models;

use App\Enums\CertificationDecisionApprovalStatus;
use App\Models\User;
use App\Modules\Certification\Models\CertificationDecision;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CertificationDecisionApproval extends ModuleModel
{
    protected $fillable = [
        'certification_decision_id',
        'approver_id',
        'approval_level',
        'approval_status',
        'notes',
        'approved_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'approval_status' => CertificationDecisionApprovalStatus::class,
            'approval_level' => 'integer',
            'approved_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function decision(): BelongsTo
    {
        return $this->belongsTo(CertificationDecision::class, 'certification_decision_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }
}
