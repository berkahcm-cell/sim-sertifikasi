<?php

namespace App\Modules\Payments\Http\Controllers\My;

use App\Enums\PaymentMethod;
use App\Models\User;
use App\Modules\PaymentManagement\Models\Payment;
use App\Modules\Payments\Models\Invoice;
use App\Modules\Payments\Models\PaymentProof;
use App\Modules\Payments\Services\PaymentGatewayService;
use App\Modules\Payments\Services\PaymentReceiptService;
use App\Modules\Payments\Services\PaymentService;
use App\Modules\Payments\Services\PaymentSettingService;
use App\Support\Rbac\DataScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MyPaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $payments,
        private readonly PaymentGatewayService $gateway,
        private readonly PaymentReceiptService $receipts,
        private readonly PaymentSettingService $settings,
        private readonly DataScope $scope,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Payment::class);

        $payments = $this->scope->payments($request->user())
            ->with(['invoice:id,invoice_number,invoice_status,total_amount', 'verifier:id,name'])
            ->orderByDesc('id')
            ->paginate(15);

        return view('payments.my.index', ['payments' => $payments]);
    }

    public function show(Request $request, Payment $payment): View
    {
        Gate::authorize('view', $payment);

        $payment->load([
            'invoice:id,invoice_number,total_amount,invoice_status,due_date,invoice_date',
            'invoice.items',
            'applicant:id,name',
            'proofs.uploader:id,name',
            'histories',
        ]);

        $setting = $this->settings->current();

        return view('payments.my.show', [
            'payment' => $payment,
            'setting' => $setting,
            'can' => [
                'submit' => Gate::allows('submit', $payment)
                    && in_array($payment->payment_status?->value, ['pending', 'rejected'], true),
                'upload_proof' => Gate::allows('uploadProof', $payment)
                    && $payment->payment_method !== PaymentMethod::PaymentGateway,
                'print' => Gate::allows('print', $payment),
            ],
        ]);
    }

    public function store(Request $request, Invoice $invoice): RedirectResponse
    {
        Gate::authorize('payInvoice', [Payment::class, $invoice]);

        $data = $request->validate([
            'payment_method' => ['required', Rule::in(array_diff(PaymentMethod::values(), [PaymentMethod::PaymentGateway->value]))],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_date' => ['required', 'date'],
            'payment_channel' => ['nullable', 'string', 'max:80'],
            'transaction_reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'proof' => ['nullable', 'file', 'max:'.(int) config('sim_serti.payment_proof_max_kb', 5120), 'mimes:'.(string) config('sim_serti.payment_proof_mimes', 'jpg,jpeg,png,pdf')],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $payment = $this->payments->create($invoice, $data, $actor, $request);

        return redirect()
            ->route('payments.my.show', $payment)
            ->with('success', 'Pembayaran '.$payment->payment_number.' berhasil dicatat.');
    }

    public function initiateGateway(Request $request, Invoice $invoice): RedirectResponse
    {
        Gate::authorize('payInvoice', [Payment::class, $invoice]);

        /** @var User $actor */
        $actor = $request->user();
        $result = $this->gateway->initiate($invoice, $actor, $request);

        $url = $result['gateway']['redirect_url'] ?? null;

        if (is_string($url) && $url !== '') {
            return redirect()->away($url);
        }

        return redirect()
            ->route('payments.my.show', $result['payment'])
            ->with('success', 'Transaksi payment gateway dibuat. Status akan diperbarui melalui webhook resmi.');
    }

    public function submit(Request $request, Payment $payment): RedirectResponse
    {
        Gate::authorize('submit', $payment);

        /** @var User $actor */
        $actor = $request->user();
        $this->payments->submit($payment, $actor, $request);

        return back()->with('success', 'Pembayaran diajukan untuk verifikasi Admin LSP.');
    }

    public function uploadProof(Request $request, Payment $payment): RedirectResponse
    {
        Gate::authorize('uploadProof', $payment);

        $data = $request->validate([
            'proof' => ['required', 'file', 'max:'.(int) config('sim_serti.payment_proof_max_kb', 5120), 'mimes:'.(string) config('sim_serti.payment_proof_mimes', 'jpg,jpeg,png,pdf')],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $this->payments->submitProof($payment, $data['proof'], $actor, $request);

        return back()->with('success', 'Bukti pembayaran diunggah dan menunggu verifikasi.');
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
            'settings' => $this->settings->current(),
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
}
