<?php

namespace App\Modules\Scheduling\Models;

use App\Enums\ScheduleApplicantStatus;
use App\Enums\ScheduleStatus;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\AssessorAssignment\Models\AssignmentRequirement;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Registration\Models\Registration;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\SchemeManagement\Models\SchemeVersion;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Models\Assessor;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AssessmentSchedule extends ModuleModel
{
    protected $fillable = [
        'schedule_number',
        'scheme_id',
        'scheme_version_id',
        'mitra_id',
        'tuk_id',
        'title',
        'assessment_date',
        'start_time',
        'end_time',
        'registration_deadline',
        'location_name',
        'room_name',
        'address_snapshot',
        'participant_capacity',
        'participant_count',
        'scheme_name_snapshot',
        'scheme_version_snapshot',
        'tuk_name_snapshot',
        'tuk_address_snapshot',
        'status',
        'mode',
        'location',
        'notes',
        'rescheduled_from_id',
        'reschedule_reason',
        'created_by',
        'updated_by',
        'published_at',
        'confirmed_at',
        'cancelled_at',
        'cancellation_reason',
        'is_public',
        'public_published_at',
        'show_schedule_number_public',
        'show_mitra_public',
        'show_assessor_public',
    ];

    protected function casts(): array
    {
        return [
            'status' => ScheduleStatus::class,
            'assessment_date' => 'date',
            'registration_deadline' => 'date',
            'participant_capacity' => 'integer',
            'participant_count' => 'integer',
            'published_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'is_public' => 'boolean',
            'public_published_at' => 'datetime',
            'show_schedule_number_public' => 'boolean',
            'show_mitra_public' => 'boolean',
            'show_assessor_public' => 'boolean',
        ];
    }

    /**
     * Jadwal yang telah disetujui untuk tampil di portal publik. Flag
     * `is_public` saja tidak cukup: waktu publikasi harus sudah tercapai dan
     * jadwal tidak boleh berstatus dibatalkan/draft internal.
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->where('is_public', true)
            ->whereNotNull('public_published_at')
            ->where('public_published_at', '<=', now('Asia/Jakarta'));
    }

    public function isPubliclyVisible(): bool
    {
        return (bool) $this->is_public
            && $this->public_published_at !== null
            && $this->public_published_at->lte(now('Asia/Jakarta'));
    }

    /**
     * Status pendaftaran versi publik berdasarkan status aktual jadwal,
     * kuota, dan batas pendaftaran.
     */
    public function publicRegistrationStatus(): string
    {
        if ($this->status === ScheduleStatus::Cancelled) {
            return 'Dibatalkan';
        }

        if (in_array($this->status, [ScheduleStatus::Draft, ScheduleStatus::Unscheduled], true)) {
            return 'Akan dibuka';
        }

        if ($this->status === ScheduleStatus::Completed
            || ($this->registration_deadline !== null
                && $this->registration_deadline->toDateString() < now('Asia/Jakarta')->toDateString())) {
            return 'Pendaftaran ditutup';
        }

        if ($this->status === ScheduleStatus::Full
            || ((int) $this->participant_capacity > 0 && (int) $this->participant_count >= (int) $this->participant_capacity)) {
            return 'Kuota penuh';
        }

        if (in_array($this->status, [ScheduleStatus::Open, ScheduleStatus::Scheduled], true)) {
            return 'Pendaftaran dibuka';
        }

        if (in_array($this->status, [ScheduleStatus::Confirmed, ScheduleStatus::InProgress, ScheduleStatus::Rescheduled], true)) {
            return 'Dijadwalkan';
        }

        return 'Akan dibuka';
    }

    public function registrationIsOpen(): bool
    {
        return $this->publicRegistrationStatus() === 'Pendaftaran dibuka';
    }

    /**
     * Status kegiatan pada halaman Uji Sedang Berlangsung. Diturunkan dari
     * status jadwal dan tanggal/waktu aktual (Asia/Jakarta), bukan sekadar
     * keberadaan jadwal.
     */
    public function ongoingStatus(): string
    {
        if ($this->status === ScheduleStatus::Cancelled) {
            return 'Dibatalkan';
        }

        if ($this->status === ScheduleStatus::Rescheduled) {
            return 'Ditunda';
        }

        if ($this->status === ScheduleStatus::Completed) {
            return 'Selesai';
        }

        $date = $this->assessment_date?->toDateString();

        if (! $date) {
            return 'Belum dimulai';
        }

        $timezone = 'Asia/Jakarta';
        $now = now($timezone);
        $start = \Illuminate\Support\Carbon::parse($date.' '.substr((string) ($this->start_time ?: '00:00'), 0, 8), $timezone);
        $end = \Illuminate\Support\Carbon::parse($date.' '.substr((string) ($this->end_time ?: '23:59'), 0, 8), $timezone);

        if ($this->status === ScheduleStatus::InProgress) {
            return $now->gt($end) ? 'Selesai' : 'Sedang berlangsung';
        }

        if ($this->status === ScheduleStatus::Draft || $this->status === ScheduleStatus::Unscheduled) {
            return 'Belum dimulai';
        }

        if ($now->lt($start)) {
            return 'Belum dimulai';
        }

        if ($now->gte($start) && $now->lte($end)) {
            return in_array($this->status, [
                ScheduleStatus::Confirmed,
                ScheduleStatus::Open,
                ScheduleStatus::Full,
                ScheduleStatus::Scheduled,
            ], true)
                ? 'Sedang berlangsung'
                : 'Belum dimulai';
        }

        return 'Selesai';
    }

    public function mitra(): BelongsTo
    {
        return $this->belongsTo(Mitra::class);
    }

    public function tuk(): BelongsTo
    {
        return $this->belongsTo(Tuk::class);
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

    public function rescheduledFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'rescheduled_from_id');
    }

    public function reschedules(): HasMany
    {
        return $this->hasMany(self::class, 'rescheduled_from_id');
    }

    public function scheduleApplicants(): HasMany
    {
        return $this->hasMany(ScheduleApplicant::class);
    }

    /**
     * Alias semantik untuk kebutuhan Sprint 15.
     */
    public function participants(): HasMany
    {
        return $this->scheduleApplicants();
    }

    public function activeParticipants(): HasMany
    {
        return $this->scheduleApplicants()
            ->whereIn('status', ScheduleApplicantStatus::occupyingValues());
    }

    public function histories(): HasMany
    {
        return $this->hasMany(AssessmentScheduleHistory::class)->latest('acted_at')->latest('id');
    }

    public function scheduleAssessors(): HasMany
    {
        return $this->hasMany(ScheduleAssessor::class);
    }

    public function assignmentRequirement(): HasOne
    {
        return $this->hasOne(AssignmentRequirement::class, 'assessment_schedule_id');
    }

    public function minutes(): HasMany
    {
        return $this->hasMany(\App\Modules\CertificationAdministration\Models\AssessmentAdminMinute::class, 'assessment_schedule_id');
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class);
    }

    public function applicants(): BelongsToMany
    {
        return $this->belongsToMany(Applicant::class, 'schedule_applicants')
            ->withPivot(['registration_id', 'status', 'notes'])
            ->withTimestamps();
    }

    public function registrations(): BelongsToMany
    {
        return $this->belongsToMany(Registration::class, 'schedule_applicants')
            ->withPivot(['applicant_id', 'status', 'notes'])
            ->withTimestamps();
    }

    public function assessors(): BelongsToMany
    {
        return $this->belongsToMany(Assessor::class, 'schedule_assessors')
            ->withPivot(['role', 'assigned_at', 'assigned_by'])
            ->withTimestamps();
    }

    public function scopeWithStatus(Builder $query, ScheduleStatus|string $status): Builder
    {
        return $query->where('status', $status instanceof ScheduleStatus ? $status->value : $status);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', ScheduleStatus::activeValues());
    }

    public function scopeOnDate(Builder $query, string $date): Builder
    {
        return $query->whereDate('assessment_date', $date);
    }

    public function scopeBetweenDates(Builder $query, string $from, string $to): Builder
    {
        return $query->whereDate('assessment_date', '>=', $from)
            ->whereDate('assessment_date', '<=', $to);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term): void {
            $query->where('schedule_number', 'ilike', "%{$term}%")
                ->orWhere('title', 'ilike', "%{$term}%")
                ->orWhere('location_name', 'ilike', "%{$term}%")
                ->orWhereHas('scheme', fn (Builder $q) => $q->where('name', 'ilike', "%{$term}%"))
                ->orWhereHas('tuk', fn (Builder $q) => $q->where('name', 'ilike', "%{$term}%"))
                ->orWhereHas('mitra', fn (Builder $q) => $q->where('name', 'ilike', "%{$term}%"));
        });
    }

    public function displayNumber(): string
    {
        return $this->schedule_number ?: 'Belum bernomor';
    }

    public function displayTitle(): string
    {
        return $this->title ?: 'Jadwal Asesmen '.$this->displayNumber();
    }

    public function capacityRemaining(): int
    {
        return max(0, (int) $this->participant_capacity - (int) $this->participant_count);
    }

    public function isFull(): bool
    {
        return $this->participant_count >= $this->participant_capacity;
    }

    public function canBeModified(): bool
    {
        return in_array($this->status, [
            ScheduleStatus::Draft,
            ScheduleStatus::Open,
            ScheduleStatus::Full,
            ScheduleStatus::Scheduled,
        ], true);
    }

    public function canBeCancelled(): bool
    {
        return ! in_array($this->status, [
            ScheduleStatus::Completed,
            ScheduleStatus::Cancelled,
        ], true);
    }

    public function canBeRescheduled(): bool
    {
        return in_array($this->status, [
            ScheduleStatus::Draft,
            ScheduleStatus::Open,
            ScheduleStatus::Full,
            ScheduleStatus::Confirmed,
            ScheduleStatus::Scheduled,
        ], true);
    }

    public function isVisibleToApplicant(): bool
    {
        return $this->status->isVisibleToApplicant();
    }

    /**
     * @return array<string, mixed>
     */
    public function snapshot(): array
    {
        return [
            'scheme_name' => $this->scheme_name_snapshot,
            'scheme_version' => $this->scheme_version_snapshot,
            'tuk_name' => $this->tuk_name_snapshot,
            'tuk_address' => $this->tuk_address_snapshot,
            'location_name' => $this->location_name,
            'room_name' => $this->room_name,
        ];
    }
}

