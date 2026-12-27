<?php

namespace App\Modules\UserManagement\Models;

use App\Models\User;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessorAuthorizationHistory extends ModuleModel
{
    protected $fillable = [
        'assessor_id',
        'scheme_id',
        'batch_id',
        'actor_id',
        'action',
        'competency_field',
        'authorized_from',
        'authorized_to',
        'requested_status',
        'details',
    ];

    protected function casts(): array
    {
        return [
            'authorized_from' => 'date',
            'authorized_to' => 'date',
            'details' => 'array',
        ];
    }

    public function assessor(): BelongsTo
    {
        return $this->belongsTo(Assessor::class);
    }

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(Scheme::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
