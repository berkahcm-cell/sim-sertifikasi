<?php

namespace App\Modules\TUKManagement\Models;

use App\Enums\TukStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\FileAttachment;
use App\Models\User;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Registration\Models\Registration;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\UserManagement\Models\Assessor;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tuk extends ModuleModel
{
    use SoftDeletes;

    protected $fillable = [
        'mitra_id',
        'code',
        'name',
        'type',
        'address',
        'city',
        'province',
        'district',
        'village',
        'postal_code',
        'phone',
        'email',
        'contact_person',
        'contact_position',
        'contact_phone',
        'contact_email',
        'capacity',
        'facilities',
        'status',
        'is_active',
        'submitted_at',
        'verified_at',
        'verified_by',
        'valid_from',
        'valid_until',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => TukStatus::class,
            'is_active' => 'boolean',
            'capacity' => 'integer',
            'facilities' => 'array',
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
            'valid_from' => 'date',
            'valid_until' => 'date',
        ];
    }

    public function mitra(): BelongsTo
    {
        return $this->belongsTo(Mitra::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function adminUsers(): HasMany
    {
        return $this->hasMany(User::class)->role(UserRole::AdminTuk->value);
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

    /**
     * Fasilitas terstruktur. Nama relasi sengaja tidak "facilities" karena
     * kolom jsonb lama juga bernama facilities dan masih dipertahankan.
     */
    public function facilityItems(): HasMany
    {
        return $this->hasMany(TukFacility::class);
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

    public function scopeStatus(Builder $query, TukStatus|string $status): Builder
    {
        return $query->where('status', $status instanceof TukStatus ? $status->value : $status);
    }

    public function scopeForMitra(Builder $query, int $mitraId): Builder
    {
        return $query->where('mitra_id', $mitraId);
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
                ->orWhere('contact_person', 'ilike', "%{$term}%")
                ->orWhereHas('mitra', fn (Builder $q) => $q->where('name', 'ilike', "%{$term}%"));
        });
    }

    /**
     * TUK dengan riwayat operasional tidak boleh dihapus fisik.
     */
    public function hasOperationalHistory(): bool
    {
        return $this->assessmentSchedules()->exists()
            || $this->registrations()->exists()
            || $this->users()->exists()
            || $this->assessors()->exists();
    }

    public function isOperational(): bool
    {
        return $this->status === TukStatus::Active;
    }

    public function statusLabel(): string
    {
        return $this->status->label();
    }
}
