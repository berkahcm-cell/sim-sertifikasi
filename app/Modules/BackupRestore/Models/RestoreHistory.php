<?php

namespace App\Modules\BackupRestore\Models;

use App\Models\User;
use App\Modules\BackupRestore\Enums\RestoreStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestoreHistory extends Model
{
    protected $fillable = [
        'backup_record_id',
        'restore_type',
        'requested_by',
        'restore_reason',
        'pre_restore_backup_id',
        'status',
        'started_at',
        'completed_at',
        'verification_result',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'status' => RestoreStatus::class,
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'verification_result' => 'array',
        ];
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
