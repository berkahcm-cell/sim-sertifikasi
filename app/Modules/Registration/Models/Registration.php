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
use App\Modules\Scheduling\Models\AttendanceRecord;
use App\Modules\Scheduling\Models\ScheduleApplicant;
use App\Modules\SchemeManagement\Models\Scheme;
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
        'tuk_id',
        'status',
        'registered_at',
        'submitted_at',
        'verified_at',
        'verified_by',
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

    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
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
}
