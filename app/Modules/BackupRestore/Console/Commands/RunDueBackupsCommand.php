<?php

namespace App\Modules\BackupRestore\Console\Commands;

use App\Modules\BackupRestore\Services\BackupSchedulerService;
use Illuminate\Console\Command;

class RunDueBackupsCommand extends Command
{
    protected $signature = 'backup:run-due';

    protected $description = 'Jalankan jadwal backup otomatis yang sudah jatuh tempo (zona waktu Asia/Jakarta)';

    public function handle(BackupSchedulerService $scheduler): int
    {
        $results = $scheduler->runDue();

        if ($results === []) {
            $this->info('Tidak ada jadwal backup yang jatuh tempo.');

            return self::SUCCESS;
        }

        foreach ($results as $result) {
            $this->line(sprintf(
                'Jadwal #%d -> backup #%s status %s%s',
                $result['schedule_id'],
                $result['backup_id'] ?? '-',
                $result['status'],
                $result['missed'] ? ' (terlambat/terlewat)' : '',
            ));
        }

        $this->info('Selesai memproses '.count($results).' jadwal backup.');

        return self::SUCCESS;
    }
}
