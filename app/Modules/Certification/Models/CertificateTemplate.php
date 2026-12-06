<?php

namespace App\Modules\Certification\Models;

use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CertificateTemplate extends ModuleModel
{
    protected $fillable = [
        'code',
        'name',
        'description',
        'background_path',
        'layout',
        'version',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'layout' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }
}
