<?php

namespace App\Modules\PartnerManagement\Models;

use App\Enums\EntityStatus;
use App\Models\User;
use App\Modules\Registration\Models\Registration;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Models\Assessor;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Mitra extends ModuleModel
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'legal_name',
        'email',
        'phone',
        'address',
        'city',
        'province',
        'postal_code',
        'contact_person',
        'contact_phone',
        'status',
        'cooperation_started_at',
        'cooperation_ended_at',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'status' => EntityStatus::class,
            'is_active' => 'boolean',
            'cooperation_started_at' => 'date',
            'cooperation_ended_at' => 'date',
        ];
    }

    public function tuk(): HasOne
    {
        return $this->hasOne(Tuk::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function assessors(): HasMany
    {
        return $this->hasMany(Assessor::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term): void {
            $query->where('name', 'ilike', "%{$term}%")
                ->orWhere('code', 'ilike', "%{$term}%")
                ->orWhere('email', 'ilike', "%{$term}%");
        });
    }
}
