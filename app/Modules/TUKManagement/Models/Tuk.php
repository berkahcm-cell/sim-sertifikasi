<?php

namespace App\Modules\TUKManagement\Models;

use App\Enums\EntityStatus;
use App\Models\User;
use App\Modules\Assessment\Models\AssessmentSchedule;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Registration\Models\Registration;
use App\Modules\UserManagement\Models\Assessor;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tuk extends ModuleModel
{
    use SoftDeletes;

    protected $fillable = [
        'mitra_id',
        'code',
        'name',
        'address',
        'city',
        'province',
        'postal_code',
        'phone',
        'email',
        'contact_person',
        'capacity',
        'facilities',
        'status',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'status' => EntityStatus::class,
            'is_active' => 'boolean',
            'capacity' => 'integer',
            'facilities' => 'array',
        ];
    }

    public function mitra(): BelongsTo
    {
        return $this->belongsTo(Mitra::class);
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

    public function assessmentSchedules(): HasMany
    {
        return $this->hasMany(AssessmentSchedule::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
