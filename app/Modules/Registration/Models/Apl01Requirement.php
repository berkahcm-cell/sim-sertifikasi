<?php

namespace App\Modules\Registration\Models;

use App\Modules\SchemeManagement\Models\Scheme;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Apl01Requirement extends ModuleModel
{
    protected $fillable = [
        'scheme_id',
        'code',
        'name',
        'description',
        'is_required',
        'allowed_file_types',
        'max_file_size',
        'is_active',
        'sequence_number',
    ];

    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'is_active' => 'boolean',
            'max_file_size' => 'integer',
            'sequence_number' => 'integer',
        ];
    }

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(Scheme::class, 'scheme_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Apl01Document::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeForScheme(Builder $query, int $schemeId): Builder
    {
        return $query->where('scheme_id', $schemeId);
    }

    public function mimesList(): string
    {
        return $this->allowed_file_types ?: (string) config('sim_serti.apl01_document_mimes', 'pdf,jpg,jpeg,png');
    }

    public function maxFileSizeKb(): int
    {
        return $this->max_file_size ?: (int) config('sim_serti.apl01_document_max_kb', 5120);
    }
}
