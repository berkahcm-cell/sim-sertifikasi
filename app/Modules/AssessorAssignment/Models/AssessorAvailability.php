<?php

namespace App\Modules\AssessorAssignment\Models;

use App\Enums\AssessorAvailabilityStatus;
use App\Modules\UserManagement\Models\Assessor;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessorAvailability extends ModuleModel
{
    protected $table = 'assessor_availability';

    protected $fillable = [
        'assessor_id',
        'availability_date',
        'start_time',
        'end_time',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'availability_date' => 'date',
            'status' => AssessorAvailabilityStatus::class,
        ];
    }

    public function assessor(): BelongsTo
    {
        return $this->belongsTo(Assessor::class);
    }

    public function scopeBlocking(Builder $query): Builder
    {
        return $query->whereIn('status', AssessorAvailabilityStatus::blockingValues());
    }

    public function blocksSchedule(string $date, string $startTime, string $endTime): bool
    {
        if (! $this->status?->blocksAssignment()) {
            return false;
        }

        if ($this->availability_date?->toDateString() !== $date) {
            return false;
        }

        // Blokir sepanjang hari berlaku untuk semua jam.
        if (! $this->start_time || ! $this->end_time) {
            return true;
        }

        return $this->start_time < $endTime && $this->end_time > $startTime;
    }
}
