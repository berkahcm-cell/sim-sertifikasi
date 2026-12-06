<?php

namespace App\Console\Commands;

use App\Modules\UserManagement\Services\LoginHistoryService;
use Illuminate\Console\Command;

class PruneLoginLogsCommand extends Command
{
    protected $signature = 'app:prune-login-logs';

    protected $description = 'Menghapus riwayat login yang melewati masa retensi.';

    public function handle(LoginHistoryService $loginHistory): int
    {
        $deleted = $loginHistory->prune();

        $this->info("{$deleted} catatan riwayat login dihapus.");

        return self::SUCCESS;
    }
}
