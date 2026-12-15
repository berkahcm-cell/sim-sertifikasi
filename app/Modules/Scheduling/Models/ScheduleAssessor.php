<?php

namespace App\Modules\Scheduling\Models;

use App\Enums\AssessorAssignmentRole;
use App\Enums\AssessorAssignmentStatus;
use App\Models\User;
use App\Modules\AssessorAssignment\Models\AssessorAssignmentHistory;
use App\Modules\UserManagement\Models\Assessor;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScheduleAssessor extends ModuleModel
{
    protected $fillable = [
        'assignment_number',
        'assessment_schedule_id',
        'assessor_id',
        'role',
        'status',
        'assigned_at',
        'assigned_by',
        'responded_at',
        'accepted_at',
        'rejected_at',
        'rejection_reason',
        'assignment_notes',
        'confirmed_at',
        'replaced_at',
        'replacement_reason',
        'replaced_by_assignment_id',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected function casts(): array
    {
        return [
            'role' => AssessorAssignmentRole::class,
            'status' => AssessorAssignmentStatus::class,
            'assigned_at' => 'datetime',
            'responded_at' => 'datetime',
            'accepted_at' => 'datetime',
            'rejected_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'replaced_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(AssessmentSchedule::class, 'assessment_schedule_id');
    }

    public function assessor(): BelongsTo
    {
        return $this->belongsTo(Assessor::class);
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function replacedBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaced_by_assignment_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(AssessorAssignmentHistory::class, 'assignment_id')
            ->latest('acted_at')
            ->latest('id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', AssessorAssignmentStatus::activeValues());
    }

    public function scopeReady(Builder $query): Builder
    {
        return $query->whereIn('status', AssessorAssignmentStatus::readyValues());
    }

    public function scopeForAssessor(Builder $query, int $assessorId): Builder
    {
        return $query->where('assessor_id', $assessorId);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term): void {
            $query->where('assignment_number', 'ilike', "%{$term}%")
                ->orWhereHas('assessor', fn (Builder $q) => $q
                    ->where('name', 'ilike', "%{$term}%")
                    ->orWhere('registration_number', 'ilike', "%{$term}%"))
                ->orWhereHas('schedule', fn (Builder $q) => $q
                    ->where('schedule_number', 'ilike', "%{$term}%")
                    ->orWhere('title', 'ilike', "%{$term}%"));
        });
    }

    public function scopeLead(Builder $query): Builder
    {
        return $query->whereIn('role', [
            AssessorAssignmentRole::LeadAssessor->value,
            AssessorAssignmentRole::LegacyLead->value,
        ]);
    }

    public function isActive(): bool
    {
        return $this->status?->isActive() ?? false;
    }

    public function isReady(): bool
    {
        return $this->status?->isReady() ?? false;
    }

    public function isLead(): bool
    {
        return $this->role?->isLead() ?? false;
    }

    public function isRespondable(): bool
    {
        return $this->status?->isRespondable() ?? false;
    }

    public function displayNumber(): string
    {
        return $this->assignment_number ?: 'TGS-BELUM';
    }

    public function roleLabel(): string
    {
        return $this->role?->label() ?? (string) $this->getRawOriginal('role');
    }

    public function statusLabel(): string
    {
        return $this->status?->label() ?? (string) $this->getRawOriginal('status');
    }

    /**
     * @return array<string, mixed>
     */
    public function historySnapshot(): array
    {
        return [
            'assignment_number' => $this->assignment_number,
            'assessment_schedule_id' => $this->assessment_schedule_id,
            'assessor_id' => $this->assessor_id,
            'role' => $this->role?->value,
            'status' => $this->status?->value,
            'assigned_at' => $this->assigned_at?->toDateTimeString(),
            'responded_at' => $this->responded_at?->toDateTimeString(),
            'confirmed_at' => $this->confirmed_at?->toDateTimeString(),
            'replaced_at' => $this->replaced_at?->toDateTimeString(),
            'cancelled_at' => $this->cancelled_at?->toDateTimeString(),
        ];
    }
}
