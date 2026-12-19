<?php

namespace App\Modules\Registration\Models;

use App\Enums\RegistrationStatus;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\PaymentManagement\Models\Payment;
use App\Modules\Payments\Models\Invoice;
use App\Modules\Scheduling\Models\AttendanceRecord;
use App\Modules\Scheduling\Models\ScheduleApplicant;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\SchemeManagement\Models\SchemeVersion;
use App\Modules\TUKManagement\Models\Tuk;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Registration extends ModuleModel
{
    protected $fillable = [
        'registration_number',
        'applicant_id',
        'mitra_id',
        'scheme_id',
        'scheme_version_id',
        'tuk_id',
        'status',
        'source',
        'created_by',
        'updated_by',
        'registered_at',
        'submitted_at',
        'verified_at',
        'verified_by',
        'withdrawn_at',
        'withdrawal_reason',
        'revision_notes',
        'rejection_reason',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => RegistrationStatus::class,
            'registered_at' => 'datetime',
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
            'withdrawn_at' => 'datetime',
        ];
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }

    public function mitra(): BelongsTo
    {
        return $this->belongsTo(Mitra::class);
    }

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(Scheme::class);
    }

    public function schemeVersion(): BelongsTo
    {
        return $this->belongsTo(SchemeVersion::class, 'scheme_version_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function tuk(): BelongsTo
    {
        return $this->belongsTo(Tuk::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function apl01Form(): HasOne
    {
        return $this->hasOne(Apl01Form::class);
    }

    public function apl02Form(): HasOne
    {
        return $this->hasOne(Apl02Form::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Apl01Document::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(RegistrationStatusHistory::class)->latest('created_at')->latest('id');
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function decisions(): HasMany
    {
        return $this->hasMany(CertificationDecision::class);
    }

    public function latestDecision(): HasOne
    {
        return $this->hasOne(CertificationDecision::class)->latestOfMany();
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function scheduleApplicants(): HasMany
    {
        return $this->hasMany(ScheduleApplicant::class);
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    public function scopeWithStatus(Builder $query, RegistrationStatus|string $status): Builder
    {
        return $query->where('status', $status instanceof RegistrationStatus ? $status->value : $status);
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
            $query->where('registration_number', 'ilike', "%{$term}%")
                ->orWhereHas('applicant', fn (Builder $q) => $q->where('name', 'ilike', "%{$term}%"));
        });
    }

    public function isEditableByApplicant(): bool
    {
        return $this->status->isEditableByApplicant();
    }

    public function displayNumber(): string
    {
        return $this->registration_number ?: 'Belum bernomor';
    }

    public function canBeSubmitted(): bool
    {
        return in_array($this->status, [RegistrationStatus::Draft, RegistrationStatus::Revision], true);
    }
}
