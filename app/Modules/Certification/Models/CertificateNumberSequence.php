<?php

namespace App\Modules\Certification\Models;

use App\Support\Models\ModuleModel;

class CertificateNumberSequence extends ModuleModel
{
    protected $fillable = [
        'scope_key',
        'format',
        'scheme_code',
        'period',
        'sequence',
        'last_generated_at',
    ];

    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'last_generated_at' => 'datetime',
        ];
    }
}
