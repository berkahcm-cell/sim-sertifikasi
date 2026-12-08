<?php

namespace App\Modules\PartnerManagement\Models;

use App\Enums\MitraStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\FileAttachment;
use App\Models\User;
use App\Modules\Registration\Models\Registration;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Models\Assessor;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Mitra extends ModuleModel
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'legal_name',
        'institution_type',
        'email',
        'phone',
        'website',
        'address',
        'province',
        'city',
        'district',
        'village',
        'postal_code',
        'contact_person',
        'contact_position',
        'contact_phone',
        'contact_email',
        'leader_name',
        'leader_position',
        'legal_number',
        'legal_date',
        'status',
        'cooperation_started_at',
        'cooperation_ended_at',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'status' => MitraStatus::class,
            'is_active' => 'boolean',
            'cooperation_started_at' => 'date',
            'cooperation_ended_at' => 'date',
            'legal_date' => 'date',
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

    public function adminUsers(): HasMany
    {
        return $this->hasMany(User::class)->role(UserRole::AdminMitra->value);
    }

    public function assessors(): HasMany
    {
        return $this->hasMany(Assessor::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(FileAttachment::class, 'attachable');
    }

    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'entity');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeStatus(Builder $query, MitraStatus|string $status): Builder
    {
        return $query->where('status', $status instanceof MitraStatus ? $status->value : $status);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term): void {
            $query->where('name', 'ilike', "%{$term}%")
                ->orWhere('code', 'ilike', "%{$term}%")
                ->orWhere('email', 'ilike', "%{$term}%")
                ->orWhere('legal_number', 'ilike', "%{$term}%")
                ->orWhere('contact_person', 'ilike', "%{$term}%");
        });
    }

    /**
     * Mitra dengan riwayat operasional tidak boleh dihapus fisik. Gunakan
     * perubahan status menjadi nonaktif/arsip.
     */
    public function hasOperationalHistory(): bool
    {
        return $this->tuk()->exists()
            || $this->users()->exists()
            || $this->assessors()->exists()
            || $this->registrations()->exists();
    }

    public function statusLabel(): string
    {
        return $this->status->label();
    }
}
