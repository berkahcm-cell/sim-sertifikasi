<?php

namespace App\Modules\TUKManagement\Models;

use App\Enums\TukFacilityStatus;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TukFacility extends ModuleModel
{
    protected $fillable = [
        'tuk_id',
        'name',
        'category',
        'description',
        'quantity',
        'condition',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'condition' => TukFacilityStatus::class,
        ];
    }

    public function tuk(): BelongsTo
    {
        return $this->belongsTo(Tuk::class);
    }

    public function scopeCategory(Builder $query, string $category): Builder
    {
        return $query->where('category', $category);
    }

    public function scopeGoodCondition(Builder $query): Builder
    {
        return $query->where('condition', TukFacilityStatus::Good->value);
    }
}
