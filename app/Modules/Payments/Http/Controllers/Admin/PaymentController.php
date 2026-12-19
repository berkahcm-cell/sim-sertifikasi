<?php

namespace App\Modules\Payments\Http\Controllers\Admin;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentRecordStatus;
use App\Models\User;
use App\Modules\PaymentManagement\Models\Payment;
use App\Modules\Payments\Models\PaymentProof;
use App\Modules\Payments\Services\PaymentReceiptService;
use App\Modules\Payments\Services\PaymentService;
use App\Modules\Payments\Services\PaymentSettingService;
use App\Modules\Payments\Services\PaymentVerificationService;
use App\Support\Rbac\DataScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $payments,
        private readonly PaymentVerificationService $verification,
        private readonly PaymentReceiptService $receipts,
        private readonly DataScope $scope,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Payment::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'payment_status' => ['nullable', Rule::in(PaymentRecordStatus::values())],
            'payment_method' => ['nullable', Rule::in(PaymentMethod::values())],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $payments = $this->scope->payments($request->user())
            ->with(['invoice:id,invoice_number,registration_id,invoice_status,total_amount', 'applicant:id,name', 'verifier:id,name'])
            ->when($filters['search'] ?? null, function ($query, string $term): void {
                $query->where(function ($inner) use ($term): void {
                    $inner->where('payment_number', 'ilike', '%'.$term.'%')
                        ->orWhere('transaction_reference', 'ilike', '%'.$term.'%')
                        ->orWhereHas('invoice', fn ($q) => $q->where('invoice_number', 'ilike', '%'.$term.'%'))
                        ->orWhereHas('applicant', fn ($q) => $q->where('name', 'ilike', '%'.$term.'%'));
                });
            })
            ->when($filters['payment_status'] ?? null, fn ($q, string $status) => $q->where('payment_status', $status))
            ->when($filters['payment_method'] ?? null, fn ($q, string $method) => $q->where('payment_method', $method))
            ->when($filters['date_from'] ?? null, fn ($q, string $date) => $q->where('payment_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($q, string $date) => $q->where('payment_date', '<=', $date))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('payments.admin-payments.index', [
            'payments' => $payments,
            'filters' => $filters,
            'statuses' => PaymentRecordStatus::options(),
            'methods' => PaymentMethod::options(),
            'can' => [
                'export' => Gate::allows('export', Payment::class),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Payment::class);

        $invoices = $this->scope->invoices($request->user())
            ->whereIn('invoice_status', [InvoiceStatus::Issued->value, InvoiceStatus::PartiallyPaid->value, InvoiceStatus::Overdue->value])
            ->with(['applicant:id,name', 'scheme:id,name'])
            ->withSum(['payments as verified_amount' => fn ($q) => $q->where('payment_status', 'verified')], 'amount')
            ->orderByDesc('id')
            ->limit(500)
            ->get();

        return view('payments.admin-payments.create', [
            'invoices' => $invoices,
            'selectedInvoiceId' => $request->integer('invoice_id') ?: null,
            'methods' => collect(PaymentMethod::options())->except(PaymentMethod::PaymentGateway->value)->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Payment::class);

        $data = $request->validate([
            'invoice_id' => ['required', 'integer', 'exists:invoices,id'],
            'payment_method' => ['required', Rule::in(PaymentMethod::values())],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_date' => ['required', 'date'],
            'payment_channel' => ['nullable', 'string', 'max:80'],
            'transaction_reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'proof' => ['nullable', 'file', 'max:'.(int) config('sim_serti.payment_proof_max_kb', 5120), 'mimes:'.(string) config('sim_serti.payment_proof_mimes', 'jpg,jpeg,png,pdf')],
        ]);

        $invoice = $this->scope->invoices($request->user())->whereKey($data['invoice_id'])->firstOrFail();

        /** @var User $actor */
        $actor = $request->user();
        $payment = $this->payments->create($invoice, $data, $actor, $request);

        return redirect()
            ->route('admin.payments.show', $payment)
            ->with('success', 'Pembayaran '.$payment->payment_number.' berhasil dicatat.');
    }

    public function show(Request $request, Payment $payment): View
    {
        Gate::authorize('view', $payment);

        $payment->load([
            'invoice:id,invoice_number,registration_id,applicant_id,scheme_id,total_amount,invoice_status,due_date,invoice_date',
            'invoice.scheme:id,name,code',
            'applicant:id,name,email',
            'registration:id,registration_number',
            'verifier:id,name',
            'creator:id,name',
            'proofs.uploader:id,name',
            'histories',
            'gatewayTransactions',
        ]);

        return view('payments.admin-payments.show', [
            'payment' => $payment,
            'can' => [
                'start_review' => Gate::allows('verify', $payment) && $payment->payment_status === PaymentRecordStatus::Submitted,
                'verify' => Gate::allows('verify', $payment) && in_array($payment->payment_status, [PaymentRecordStatus::Submitted, PaymentRecordStatus::UnderReview], true),
                'reject' => Gate::allows('reject', $payment) && in_array($payment->payment_status, [PaymentRecordStatus::Submitted, PaymentRecordStatus::UnderReview], true),
                'cancel' => Gate::allows('cancel', $payment) && in_array($payment->payment_status, [PaymentRecordStatus::Pending, PaymentRecordStatus::Submitted, PaymentRecordStatus::UnderReview, PaymentRecordStatus::Rejected], true),
                'refund' => Gate::allows('refund', $payment) && $payment->payment_status === PaymentRecordStatus::Verified,
                'print' => Gate::allows('print', $payment),
            ],
        ]);
    }

    public function startReview(Request $request, Payment $payment): RedirectResponse
    {
        Gate::authorize('verify', $payment);

        /** @var User $actor */
        $actor = $request->user();
        $this->verification->startReview($payment, $actor, $request);

        return back()->with('success', 'Pembayaran mulai direview.');
    }

    public function verify(Request $request, Payment $payment): RedirectResponse
    {
        Gate::authorize('verify', $payment);

        $data = $request->validate(['notes' => ['nullable', 'string', 'max:2000']]);

        /** @var User $actor */
        $actor = $request->user();
        $this->verification->verify($payment, $actor, $data['notes'] ?? null, $request);

        return back()->with('success', 'Pembayaran '.$payment->payment_number.' terverifikasi.');
    }

    public function reject(Request $request, Payment $payment): RedirectResponse
    {
        Gate::authorize('reject', $payment);

        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $this->verification->reject($payment, $data['rejection_reason'], $actor, $request);

        return back()->with('success', 'Pembayaran ditolak.');
    }

    public function cancel(Request $request, Payment $payment): RedirectResponse
    {
        Gate::authorize('cancel', $payment);

        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']]);

        /** @var User $actor */
        $actor = $request->user();
        $this->payments->cancel($payment, $data['reason'], $actor, $request);

        return back()->with('success', 'Pembayaran dibatalkan.');
    }

    public function refund(Request $request, Payment $payment): RedirectResponse
    {
        Gate::authorize('refund', $payment);

        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']]);

        /** @var User $actor */
        $actor = $request->user();
        $this->payments->refund($payment, $data['reason'], $actor, $request);

        return back()->with('success', 'Pengembalian dana dicatat.');
    }

    public function downloadProof(Request $request, Payment $payment, PaymentProof $proof)
    {
        Gate::authorize('downloadProof', [$payment, $proof]);

        if (! Storage::disk('local')->exists($proof->storage_path)) {
            abort(404);
        }

        return Storage::disk('local')->download($proof->storage_path, $proof->original_filename, [
            'Content-Type' => $proof->mime_type ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function receipt(Request $request, Payment $payment): View
    {
        Gate::authorize('print', $payment);

        return view('payments.receipt', [
            'payment' => $payment->load(['invoice.items', 'applicant', 'registration.applicant', 'invoice.scheme', 'verifier']),
            'settings' => app(PaymentSettingService::class)->current(),
            'generatedAt' => now('Asia/Jakarta'),
        ]);
    }

    public function receiptPdf(Request $request, Payment $payment)
    {
        Gate::authorize('print', $payment);

        return response($this->receipts->pdf($payment), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$this->receipts->filename($payment).'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        Gate::authorize('export', Payment::class);

        $filters = $request->validate([
            'payment_status' => ['nullable', Rule::in(PaymentRecordStatus::values())],
            'payment_method' => ['nullable', Rule::in(PaymentMethod::values())],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $rows = $this->scope->payments($request->user())
            ->with(['invoice:id,invoice_number', 'applicant:id,name'])
            ->when($filters['payment_status'] ?? null, fn ($q, string $status) => $q->where('payment_status', $status))
            ->when($filters['payment_method'] ?? null, fn ($q, string $method) => $q->where('payment_method', $method))
            ->when($filters['date_from'] ?? null, fn ($q, string $date) => $q->where('payment_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($q, string $date) => $q->where('payment_date', '<=', $date))
            ->orderByDesc('id')
            ->limit(10000)
            ->get();

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Nomor Pembayaran', 'Invoice', 'Asesi', 'Tanggal', 'Metode', 'Nominal', 'Status', 'Referensi']);

            foreach ($rows as $payment) {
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
        }, 'pembayaran-'.now('Asia/Jakarta')->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
