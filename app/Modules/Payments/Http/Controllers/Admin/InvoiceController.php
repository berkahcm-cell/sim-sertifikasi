<?php

namespace App\Modules\Payments\Http\Controllers\Admin;

use App\Enums\InvoiceStatus;
use App\Enums\RegistrationStatus;
use App\Models\User;
use App\Modules\PaymentManagement\Models\Payment;
use App\Modules\Payments\Models\Invoice;
use App\Modules\Payments\Services\InvoicePdfService;
use App\Modules\Payments\Services\InvoiceService;
use App\Modules\Payments\Services\PaymentSettingService;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Support\Rbac\DataScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvoiceController extends Controller
{
    public function __construct(
        private readonly InvoiceService $invoices,
        private readonly InvoicePdfService $pdf,
        private readonly DataScope $scope,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Invoice::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(InvoiceStatus::values())],
            'scheme_id' => ['nullable', 'integer', 'exists:schemes,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $query = $this->scope->invoices($request->user())
            ->search($filters['search'] ?? null)
            ->when($filters['status'] ?? null, fn ($q, string $status) => $q->where('invoice_status', $status))
            ->when($filters['scheme_id'] ?? null, fn ($q, $value) => $q->where('scheme_id', (int) $value))
            ->when($filters['date_from'] ?? null, fn ($q, string $date) => $q->whereDate('invoice_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($q, string $date) => $q->whereDate('invoice_date', '<=', $date));

        $invoices = (clone $query)
            ->with(['applicant:id,name', 'scheme:id,name,code', 'mitra:id,name', 'tuk:id,name'])
            ->withSum(['payments as verified_amount' => fn ($q) => $q->where('payment_status', 'verified')], 'amount')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('payments.invoices.index', [
            'invoices' => $invoices,
            'filters' => $filters,
            'statuses' => InvoiceStatus::options(),
            'schemes' => Scheme::query()->orderBy('name')->get(['id', 'name', 'code']),
            'can' => [
                'create' => Gate::allows('create', Invoice::class),
                'export' => Gate::allows('export', Invoice::class),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Invoice::class);

        $registrations = $this->scope->registrations($request->user())
            ->whereIn('status', [RegistrationStatus::Submitted->value, RegistrationStatus::UnderReview->value, RegistrationStatus::Verified->value])
            ->with(['applicant:id,name', 'scheme:id,name,code', 'mitra:id,name', 'tuk:id,name'])
            ->orderByDesc('id')
            ->limit(500)
            ->get();

        return view('payments.invoices.create', [
            'registrations' => $registrations,
            'selectedRegistrationId' => $request->integer('registration_id') ?: null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Invoice::class);

        $data = $request->validate([
            'registration_id' => ['required', 'integer', 'exists:registrations,id'],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:invoice_date'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'additional_fee' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $registration = $this->scope->registrations($request->user())
            ->whereKey($data['registration_id'])
            ->firstOrFail();

        /** @var User $actor */
        $actor = $request->user();
        $invoice = $this->invoices->createDraft($registration, $data, $actor, $request);

        return redirect()
            ->route('admin.invoices.show', $invoice)
            ->with('success', 'Invoice '.$invoice->invoice_number.' berhasil dibuat.');
    }

    public function show(Request $request, Invoice $invoice): View
    {
        Gate::authorize('view', $invoice);

        $invoice->load([
            'applicant:id,name,email,phone',
            'registration:id,registration_number',
            'scheme:id,name,code',
            'mitra:id,name',
            'tuk:id,name',
            'items',
            'histories.actor:id,name',
            'payments' => fn ($q) => $q->with(['verifier:id,name'])->latest('id'),
        ]);

        return view('payments.invoices.show', [
            'invoice' => $invoice,
            'can' => [
                'update' => Gate::allows('update', $invoice),
                'issue' => Gate::allows('issue', $invoice),
                'cancel' => Gate::allows('cancel', $invoice),
                'print' => Gate::allows('print', $invoice),
                'create_payment' => Gate::allows('create', Payment::class),
                'history' => Gate::allows('viewHistory', $invoice),
            ],
        ]);
    }

    public function edit(Request $request, Invoice $invoice): View
    {
        Gate::authorize('update', $invoice);

        return view('payments.invoices.edit', [
            'invoice' => $invoice->load(['items', 'applicant:id,name', 'scheme:id,name']),
        ]);
    }

    public function update(Request $request, Invoice $invoice): RedirectResponse
    {
        Gate::authorize('update', $invoice);

        $data = $request->validate([
            'invoice_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:invoice_date'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'additional_fee' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $this->invoices->updateDraft($invoice, $data, $actor, $request);

        return redirect()
            ->route('admin.invoices.show', $invoice)
            ->with('success', 'Invoice draf berhasil diperbarui.');
    }

    public function issue(Request $request, Invoice $invoice): RedirectResponse
    {
        Gate::authorize('issue', $invoice);

        /** @var User $actor */
        $actor = $request->user();
        $this->invoices->issue($invoice, $actor, $request);

        return back()->with('success', 'Invoice '.$invoice->invoice_number.' diterbitkan.');
    }

    public function cancel(Request $request, Invoice $invoice): RedirectResponse
    {
        Gate::authorize('cancel', $invoice);

        $data = $request->validate([
            'cancel_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $this->invoices->cancel($invoice, $data['cancel_reason'], $actor, $request);

        return back()->with('success', 'Invoice dibatalkan.');
    }

    public function print(Request $request, Invoice $invoice): View
    {
        Gate::authorize('print', $invoice);

        return view('payments.invoices.pdf', [
            'invoice' => $invoice->load(['applicant', 'registration', 'scheme', 'mitra', 'tuk', 'items', 'creator']),
            'settings' => app(PaymentSettingService::class)->current(),
            'generatedAt' => now('Asia/Jakarta'),
        ]);
    }

    public function pdf(Request $request, Invoice $invoice)
    {
        Gate::authorize('print', $invoice);

        return response($this->pdf->pdf($invoice), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$this->pdf->filename($invoice).'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        Gate::authorize('export', Invoice::class);

        $filters = $request->validate([
            'status' => ['nullable', Rule::in(InvoiceStatus::values())],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $rows = $this->scope->invoices($request->user())
            ->with(['applicant:id,name', 'scheme:id,name', 'mitra:id,name'])
            ->when($filters['status'] ?? null, fn ($q, string $status) => $q->where('invoice_status', $status))
            ->when($filters['date_from'] ?? null, fn ($q, string $date) => $q->whereDate('invoice_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($q, string $date) => $q->whereDate('invoice_date', '<=', $date))
            ->orderByDesc('id')
            ->limit(10000)
            ->get();

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Nomor Invoice', 'Tanggal', 'Jatuh Tempo', 'Asesi', 'Skema', 'Mitra', 'Total', 'Status']);

            foreach ($rows as $invoice) {
                fputcsv($out, [
                    $invoice->invoice_number,
                    $invoice->invoice_date?->toDateString(),
                    $invoice->due_date?->toDateString(),
                    $invoice->applicant?->name,
                    $invoice->scheme?->name,
                    $invoice->mitra?->name,
                    (float) $invoice->total_amount,
                    $invoice->invoice_status?->label(),
                ]);
            }

            fclose($out);
        }, 'invoice-'.now('Asia/Jakarta')->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
