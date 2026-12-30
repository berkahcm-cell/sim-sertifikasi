<?php

namespace App\Modules\BackupRestore\Models;

use App\Models\User;
use App\Modules\BackupRestore\Enums\RestoreStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestoreHistory extends Model
{
    protected $fillable = [
        'restore_code',
        'backup_record_id',
        'restore_type',
        'target_environment',
        'requested_by',
        'approved_by',
        'restore_reason',
        'pre_restore_backup_id',
        'safety_backup_id',
        'status',
        'started_at',
        'completed_at',
        'duration_seconds',
        'verification_result',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'status' => RestoreStatus::class,
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'duration_seconds' => 'integer',
            'verification_result' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (RestoreHistory $history): void {
            if (! $history->restore_code) {
                $history->restore_code = 'RS-'.now('Asia/Jakarta')->format('Ymd').'-'.bin2hex(random_bytes(3));
            }
            if (! $history->target_environment) {
                $history->target_environment = 'production';
            }
        });

        static::saving(function (RestoreHistory $history): void {
            if ($history->safety_backup_id && ! $history->pre_restore_backup_id) {
                $history->pre_restore_backup_id = $history->safety_backup_id;
            } elseif ($history->pre_restore_backup_id && ! $history->safety_backup_id) {
                $history->safety_backup_id = $history->pre_restore_backup_id;
            }
        });
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function safetyBackup(): BelongsTo
    {
        return $this->belongsTo(BackupRecord::class, 'safety_backup_id')->withTrashed();
    }

    public function backupRecord(): BelongsTo
    {
        return $this->belongsTo(BackupRecord::class, 'backup_record_id')->withTrashed();
    }

    public function preRestoreBackup(): BelongsTo
    {
        return $this->belongsTo(BackupRecord::class, 'pre_restore_backup_id')->withTrashed();
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}
