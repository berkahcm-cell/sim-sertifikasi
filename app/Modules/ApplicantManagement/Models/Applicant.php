<?php

namespace App\Modules\ApplicantManagement\Models;

use App\Enums\EntityStatus;
use App\Models\User;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Registration\Models\Registration;
use App\Modules\Scheduling\Models\ScheduleApplicant;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Applicant extends ModuleModel
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'nik',
        'name',
        'email',
        'phone',
        'gender',
        'birth_place',
        'birth_date',
        'address',
        'city',
        'province',
        'postal_code',
        'education_level',
        'occupation',
        'photo_path',
        'status',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => EntityStatus::class,
            'is_active' => 'boolean',
            'birth_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function scheduleApplicants(): HasMany
    {
        return $this->hasMany(ScheduleApplicant::class);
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
                ->orWhere('nik', 'ilike', "%{$term}%")
                ->orWhere('email', 'ilike', "%{$term}%");
        });
    }
}
