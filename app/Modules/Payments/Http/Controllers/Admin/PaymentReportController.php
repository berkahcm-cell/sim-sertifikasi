<?php

namespace App\Modules\Payments\Http\Controllers\Admin;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentRecordStatus;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Payments\Services\PaymentReportService;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentReportController extends Controller
{
    public function __construct(private readonly PaymentReportService $reports) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->can('payment-reports.view'), 403);

        $filters = $this->filters($request);
        $dashboard = $this->reports->dashboard($request->user(), $filters);
        $paymentRows = $this->reports->paymentRows($request->user(), $filters)->take(100);
        $invoiceRows = $this->reports->invoiceRows($request->user(), $filters)->take(100);

        return view('payments.reports.index', [
            'dashboard' => $dashboard,
            'payments' => $paymentRows,
            'invoices' => $invoiceRows,
            'filters' => $filters,
            'schemes' => Scheme::query()->orderBy('name')->get(['id', 'name', 'code']),
            'mitras' => Mitra::query()->orderBy('name')->get(['id', 'name']),
            'tuks' => Tuk::query()->orderBy('name')->get(['id', 'name']),
            'invoiceStatuses' => InvoiceStatus::options(),
            'paymentStatuses' => PaymentRecordStatus::options(),
            'paymentMethods' => PaymentMethod::options(),
            'can' => [
                'export' => $request->user()->can('payment-reports.export'),
            ],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        abort_unless($request->user()->can('payment-reports.export'), 403);

        $filters = $this->filters($request);
        $payments = $this->reports->paymentRows($request->user(), $filters);

        return response()->streamDownload(function () use ($payments): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Nomor Pembayaran', 'Invoice', 'Asesi', 'Tanggal', 'Metode', 'Nominal', 'Status', 'Referensi']);

            foreach ($payments as $payment) {
                fputcsv($out, [
                    $payment->payment_number,
                    $payment->invoice?->invoice_number,
                    $payment->applicant?->name,
                    $payment->payment_date?->toDateString(),
                    $payment->payment_method?->label(),
                    (float) $payment->amount,
                    $payment->payment_status?->label(),
                    $payment->transaction_reference,
                ]);
            }

            fclose($out);
        }, 'laporan-keuangan-'.now('Asia/Jakarta')->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(Request $request): array
    {
        return $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'scheme_id' => ['nullable', 'integer', 'exists:schemes,id'],
            'mitra_id' => ['nullable', 'integer', 'exists:mitras,id'],
            'tuk_id' => ['nullable', 'integer', 'exists:tuks,id'],
            'status' => ['nullable', Rule::in(InvoiceStatus::values())],
            'payment_status' => ['nullable', Rule::in(PaymentRecordStatus::values())],
            'payment_method' => ['nullable', Rule::in(PaymentMethod::values())],
            'search' => ['nullable', 'string', 'max:150'],
        ]);
    }
}
