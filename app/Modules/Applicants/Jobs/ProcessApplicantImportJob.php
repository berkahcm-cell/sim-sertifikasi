<?php

namespace App\Modules\Applicants\Jobs;

use App\Modules\Applicants\Models\ApplicantImportBatch;
use App\Modules\Applicants\Services\ApplicantImportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessApplicantImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $batchId) {}

    public function handle(ApplicantImportService $imports): void
    {
        $batch = ApplicantImportBatch::query()->find($this->batchId);

        if (! $batch) {
            return;
        }

        $imports->processBatch($batch, $batch->user);
    }
}
