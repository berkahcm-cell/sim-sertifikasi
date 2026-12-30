<?php

namespace App\Modules\WhatsAppNotification\Console\Commands;

use App\Modules\WhatsAppNotification\Services\WhatsAppNotificationService;
use Illuminate\Console\Command;

class PruneWhatsAppLogsCommand extends Command
{
    protected $signature = 'whatsapp:prune-logs {--days= : Jumlah hari retensi (default dari konfigurasi)}';

    protected $description = 'Hapus log notifikasi WhatsApp yang melewati masa retensi privasi';

    public function handle(WhatsAppNotificationService $notifications): int
    {
        $option = $this->option('days');
        $days = $option !== null && $option !== ''
            ? (int) $option
            : (int) config('sim_serti.whatsapp.retention_days', 365);

        $deleted = $notifications->pruneOlderThan($days);

        $this->info("Retensi log WhatsApp selesai: {$deleted} log dihapus (retensi {$days} hari).");

        return self::SUCCESS;
    }
}
