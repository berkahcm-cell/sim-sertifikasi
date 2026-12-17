<?php

namespace App\Modules\CertificationDecisions\Models;

use App\Models\User;
use App\Modules\Certification\Models\CertificationDecision;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CertificationDecisionHistory extends ModuleModel
{
    protected $fillable = [
        'certification_decision_id',
        'action',
        'previous_status',
        'new_status',
        'notes',
        'changed_by',
        'changed_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'changed_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function decision(): BelongsTo
    {
        return $this->belongsTo(CertificationDecision::class, 'certification_decision_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
