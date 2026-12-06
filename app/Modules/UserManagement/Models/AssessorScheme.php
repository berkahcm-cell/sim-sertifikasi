<?php

namespace App\Modules\UserManagement\Models;

use App\Modules\SchemeManagement\Models\Scheme;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessorScheme extends ModuleModel
{
    protected $fillable = [
        'assessor_id',
        'scheme_id',
        'assigned_at',
        'expires_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'assigned_at' => 'date',
            'expires_at' => 'date',
            'is_active' => 'boolean',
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
}
