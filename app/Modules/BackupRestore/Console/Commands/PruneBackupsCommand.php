<?php

namespace App\Modules\BackupRestore\Console\Commands;

use App\Modules\BackupRestore\Services\RetentionService;
use Illuminate\Console\Command;

class PruneBackupsCommand extends Command
{
    protected $signature = 'backup:prune';

    protected $description = 'Terapkan kebijakan retensi backup tanpa menghapus backup protected/aktif/valid terakhir';

    public function handle(RetentionService $retention): int
    {
        $result = $retention->prune();

        $this->info(sprintf(
            'Retensi backup selesai: %d dihapus, %d dilewati.',
            $result['deleted'],
            $result['skipped'],
        ));

        return self::SUCCESS;
    }
}
