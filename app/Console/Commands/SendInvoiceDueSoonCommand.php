<?php

namespace App\Console\Commands;

use App\Enums\InvoiceStatus;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Payments\Models\Invoice;
use App\Modules\Payments\Services\InvoiceService;
use Illuminate\Console\Command;

class SendInvoiceDueSoonCommand extends Command
{
    protected $signature = 'app:send-invoice-due-soon {--days= : Jarak hari sebelum jatuh tempo}';

    protected $description = 'Menandai invoice jatuh tempo dan mengirim notifikasi invoice yang mendekati jatuh tempo.';

    public function handle(InvoiceService $invoices, NotificationService $notifications): int
    {
        $overdue = $invoices->markOverdue();
        $days = $this->option('days') !== null
            ? max(0, (int) $this->option('days'))
            : max(0, (int) config('sim_serti.invoice_due_soon_days', 3));

        $today = now('Asia/Jakarta')->startOfDay();
        $until = $today->copy()->addDays($days)->toDateString();

        $dueSoon = Invoice::query()
            ->whereIn('invoice_status', [InvoiceStatus::Issued->value, InvoiceStatus::PartiallyPaid->value])
            ->whereDate('due_date', '>=', $today->toDateString())
            ->whereDate('due_date', '<=', $until)
            ->with(['applicant.user', 'scheme'])
            ->get();

        foreach ($dueSoon as $invoice) {
            $daysLeft = max(0, (int) $today->diffInDays($invoice->due_date, false));
            $notifications->invoiceDueSoon($invoice, $daysLeft);
        }

        $this->info("{$overdue} invoice ditandai jatuh tempo; {$dueSoon->count()} pengingat diproses.");

        return self::SUCCESS;
    }
}
