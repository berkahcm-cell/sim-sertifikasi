<?php

namespace App\Modules\BackupRestore\Models;

use App\Models\User;
use App\Modules\BackupRestore\Enums\BackupFrequency;
use App\Modules\BackupRestore\Enums\BackupType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BackupSchedule extends Model
{
    protected $fillable = [
        'name',
        'backup_type',
        'frequency',
        'execution_time',
        'schedule_time',
        'day_of_week',
        'day_of_month',
        'retention_days',
        'retention_daily',
        'retention_weekly',
        'retention_monthly',
        'storage_disk',
        'storage_location_id',
        'encryption_enabled',
        'verify_after',
        'notify_enabled',
        'is_active',
        'enabled',
        'last_run_at',
        'next_run_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'backup_type' => BackupType::class,
            'frequency' => BackupFrequency::class,
            'day_of_week' => 'integer',
            'day_of_month' => 'integer',
            'retention_days' => 'integer',
            'encryption_enabled' => 'boolean',
            'verify_after' => 'boolean',
            'notify_enabled' => 'boolean',
            'is_active' => 'boolean',
            'enabled' => 'boolean',
            'storage_location_id' => 'integer',
            'retention_daily' => 'integer',
            'retention_weekly' => 'integer',
            'retention_monthly' => 'integer',
            'last_run_at' => 'datetime',
            'next_run_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (BackupSchedule $schedule): void {
            if ($schedule->schedule_time && ! $schedule->isDirty('execution_time')) {
                $schedule->execution_time = $schedule->schedule_time;
            }
            if ($schedule->execution_time && ! $schedule->schedule_time) {
                $schedule->schedule_time = $schedule->execution_time;
            }
            if (array_key_exists('enabled', $schedule->getAttributes()) && ! $schedule->isDirty('is_active')) {
                $schedule->is_active = (bool) $schedule->enabled;
            } elseif (! $schedule->isDirty('enabled')) {
                $schedule->enabled = (bool) $schedule->is_active;
            }
        });
    }

    public function storageLocation(): BelongsTo
    {
        return $this->belongsTo(BackupStorageLocation::class, 'storage_location_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function backups(): HasMany
    {
        return $this->hasMany(BackupRecord::class, 'backup_schedule_id');
    }

    public function frequencyLabel(): string
    {
        $label = $this->frequency?->label() ?? '-';

        if ($this->frequency === BackupFrequency::Weekly) {
            $days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            $label .= ', '.($days[(int) $this->day_of_week] ?? '-');
        }

        if ($this->frequency === BackupFrequency::Monthly) {
            $label .= ', tanggal '.((int) $this->day_of_month);
        }

        return $label;
    }

    public function executionTimeLabel(): string
    {
        return substr((string) $this->execution_time, 0, 5).' WIB';
    }
}
