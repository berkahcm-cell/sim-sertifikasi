<?php

namespace App\Modules\Payments\Http\Controllers\My;

use App\Enums\InvoiceStatus;
use App\Modules\PaymentManagement\Models\Payment;
use App\Modules\Payments\Models\Invoice;
use App\Modules\Payments\Services\PaymentGatewayService;
use App\Modules\Payments\Services\PaymentSettingService;
use App\Support\Rbac\DataScope;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Portal invoice untuk Asesi, Admin Mitra, Admin TUK, dan Direktur.
 * Semua query dibatasi DataScope sehingga ID invoice dari browser tidak dapat
 * membuka milik pihak lain (anti-IDOR).
 */
class MyInvoiceController extends Controller
{
    public function __construct(
        private readonly DataScope $scope,
        private readonly PaymentSettingService $settings,
        private readonly PaymentGatewayService $gateway,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Invoice::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'string', 'max:30'],
        ]);

        $invoices = $this->scope->invoices($request->user())
            ->with(['scheme:id,name,code', 'applicant:id,name', 'mitra:id,name'])
            ->withSum(['payments as verified_amount' => fn ($q) => $q->where('payment_status', 'verified')], 'amount')
            ->search($filters['search'] ?? null)
            ->when($filters['status'] ?? null, fn ($q, string $status) => $q->where('invoice_status', $status))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('payments.my.invoices.index', [
            'invoices' => $invoices,
            'filters' => $filters,
            'statuses' => InvoiceStatus::options(),
        ]);
    }

    public function show(Request $request, Invoice $invoice): View
    {
        Gate::authorize('view', $invoice);

        $invoice->load([
            'items',
            'scheme:id,name,code',
            'applicant:id,name',
            'mitra:id,name',
            'tuk:id,name',
            'payments' => fn ($q) => $q->with(['proofs'])->orderByDesc('id'),
        ]);

        return view('payments.my.invoices.show', [
            'invoice' => $invoice,
            'setting' => $this->settings->current(),
            'gatewayEnabled' => $this->gateway->isConfigured(),
            'can' => [
                'pay' => Gate::allows('payInvoice', [Payment::class, $invoice]),
                'print' => Gate::allows('print', $invoice),
            ],
        ]);
    }
}
