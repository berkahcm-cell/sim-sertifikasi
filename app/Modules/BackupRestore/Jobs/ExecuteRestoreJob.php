<?php

namespace App\Modules\BackupRestore\Jobs;

use App\Models\User;
use App\Modules\BackupRestore\Models\RestoreHistory;
use App\Modules\BackupRestore\Services\RestoreService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ExecuteRestoreJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 3600;

    public int $tries = 1;

    public function __construct(
        public readonly int $restoreHistoryId,
        public readonly int $userId,
    ) {}

    public function handle(RestoreService $restoreService): void
    {
        $history = RestoreHistory::query()->find($this->restoreHistoryId);
        $actor = User::query()->find($this->userId);

        if (! $history || ! $actor) {
            return;
        }

        $restoreService->execute($history, $actor);
    }
}
