<?php

namespace App\Modules\Certification\Models;

use App\Models\User;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
        'is_default',
        'paper_size',
        'orientation',
        'label',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'layout' => 'array',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
        ];
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
