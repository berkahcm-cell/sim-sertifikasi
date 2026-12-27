<?php

namespace App\Modules\UserManagement\Jobs;

use App\Modules\UserManagement\Models\AssessorImportBatch;
use App\Modules\UserManagement\Services\AssessorImportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessAssessorImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $batchId) {}

    public function handle(AssessorImportService $imports): void
    {
        $batch = AssessorImportBatch::query()->find($this->batchId);

        if (! $batch) {
            return;
        }

        $imports->processBatch($batch, $batch->user);
    }
}
