<?php

namespace App\Modules\BackupRestore\Jobs;

use App\Modules\BackupRestore\Models\BackupRecord;
use App\Modules\BackupRestore\Services\BackupService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RunBackupJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 3600;

    public int $tries = 1;

    public function __construct(
        public readonly int $backupRecordId,
    ) {}

    public function handle(BackupService $backupService): void
    {
        $record = BackupRecord::query()->find($this->backupRecordId);

        if (! $record) {
            return;
        }

        $backupService->run($record);
    }
}
