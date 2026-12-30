<?php

namespace App\Modules\BackupRestore\Models;

use App\Models\User;
use App\Modules\BackupRestore\Enums\BackupStatus;
use App\Modules\BackupRestore\Enums\BackupType;
use App\Modules\BackupRestore\Enums\VerificationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BackupRecord extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'backup_uuid',
        'backup_code',
        'backup_scope',
        'backup_name',
        'backup_type',
        'storage_location_id',
        'storage_disk',
        'storage_path',
        'archive_path',
        'archive_filename',
        'file_size',
        'archive_size',
        'checksum',
        'checksum_sha256',
        'encryption_status',
        'encryption_enabled',
        'encryption_version',
        'manifest_path',
        'database_name',
        'application_version',
        'database_version',
        'status',
        'verification_status',
        'verification_message',
        'is_protected',
        'created_by',
        'backup_schedule_id',
        'trigger_type',
        'triggered_by',
        'retention_days',
        'description',
        'metadata',
        'started_at',
        'completed_at',
        'verified_at',
        'duration_seconds',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'backup_type' => BackupType::class,
            'status' => BackupStatus::class,
            'verification_status' => VerificationStatus::class,
            'file_size' => 'integer',
            'archive_size' => 'integer',
            'duration_seconds' => 'integer',
            'is_protected' => 'boolean',
            'encryption_enabled' => 'boolean',
            'retention_days' => 'integer',
            'metadata' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function storageLocation(): BelongsTo
    {
        return $this->belongsTo(BackupStorageLocation::class, 'storage_location_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(BackupSchedule::class, 'backup_schedule_id');
    }

    public function restoreHistories(): HasMany
    {
        return $this->hasMany(RestoreHistory::class, 'backup_record_id');
    }

    /** @param Builder<BackupRecord> $query */
    public function scopeUsable(Builder $query): Builder
    {
        return $query->whereIn('status', [
            BackupStatus::Completed->value,
            BackupStatus::Verified->value,
        ]);
    }

    /** @param Builder<BackupRecord> $query */
    public function scopeRestorable(Builder $query): Builder
    {
        return $query->usable()->whereIn('backup_type', [
            BackupType::Database->value,
            BackupType::File->value,
            BackupType::Full->value,
        ]);
    }

    public function isUsable(): bool
    {
        return $this->status instanceof BackupStatus && $this->status->isUsable();
    }

    public function isRestorable(): bool
    {
        return $this->isUsable() && in_array($this->backup_type, [BackupType::Database, BackupType::File, BackupType::Full], true);
    }

    public function isEncrypted(): bool
    {
        return $this->encryption_status === 'encrypted' || (bool) $this->encryption_enabled;
    }

    public function humanSize(): string
    {
        $bytes = max(0, (int) $this->file_size);
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $index = 0;

        while ($bytes >= 1024 && $index < count($units) - 1) {
            $bytes /= 1024;
            $index++;
        }

        return sprintf('%s %s', number_format($bytes, $index === 0 ? 0 : 2, ',', '.'), $units[$index]);
    }
}
