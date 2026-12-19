<?php

namespace Tests\Feature\Payments;

use App\Enums\CertificationFeeStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Payments\Models\CertificationFee;
use App\Modules\Payments\Models\Invoice;
use App\Modules\Payments\Models\PaymentGatewayTransaction;
use App\Modules\Payments\Models\PaymentHistory;
use App\Modules\Payments\Services\CertificationFeeService;
use App\Modules\Payments\Services\InvoiceService;
use App\Modules\Payments\Services\PaymentGatewayService;
use App\Modules\Payments\Services\PaymentReportService;
use App\Modules\Payments\Services\PaymentService;
use App\Modules\Payments\Services\PaymentSettingService;
use App\Modules\Payments\Services\PaymentVerificationService;
use App\Modules\Registration\Models\Registration;
use App\Modules\Registration\Services\RegistrationService;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PaymentModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
        Storage::fake('local');
    }

    public function test_fee_resolution_prefers_mitra_override_and_respects_effective_period(): void
    {
        $ctx = $this->context();
        $admin = $this->adminLsp();
        $fees = app(CertificationFeeService::class);

        $global = CertificationFee::factory()->create([
            'scheme_id' => $ctx['scheme']->id,
            'mitra_id' => null,
            'amount' => 500000,
            'effective_from' => now()->subDays(10)->toDateString(),
            'effective_until' => now()->addMonth()->toDateString(),
        ]);

        $override = CertificationFee::factory()->create([
            'scheme_id' => $ctx['scheme']->id,
            'mitra_id' => $ctx['mitra']->id,
            'amount' => 350000,
            'effective_from' => now()->subDays(5)->toDateString(),
            'effective_until' => now()->addMonth()->toDateString(),
        ]);

        CertificationFee::factory()->inactive()->create([
            'scheme_id' => $ctx['scheme']->id,
            'mitra_id' => $ctx['mitra']->id,
            'amount' => 100000,
            'effective_from' => now()->subDay()->toDateString(),
        ]);

        $this->assertSame((int) $override->id, (int) $fees->resolveFor($ctx['scheme']->id, $ctx['mitra']->id)->id);
        $this->assertSame((int) $global->id, (int) $fees->resolveFor($ctx['scheme']->id, null)->id);
        $this->assertNull($fees->resolveFor($ctx['scheme']->id, $ctx['mitra']->id, now()->addYear()->toDateString()));

        $this->actingAs($admin)
            ->post(route('admin.certification-fees.store'), [
                'scheme_id' => $ctx['scheme']->id,
                'fee_name' => 'Tarif Baru',
                'amount' => 750000,
                'effective_from' => now()->addMonths(2)->toDateString(),
                'effective_until' => now()->addMonths(4)->toDateString(),
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('certification_fees', [
            'scheme_id' => $ctx['scheme']->id,
            'fee_name' => 'Tarif Baru',
            'status' => CertificationFeeStatus::Active->value,
        ]);

        $fee = CertificationFee::query()->where('fee_name', 'Tarif Baru')->firstOrFail();

        $this->expectException(ValidationException::class);
        $fees->create([
            'scheme_id' => $ctx['scheme']->id,
            'fee_name' => 'Tumpang Tindih',
            'amount' => 100000,
            'effective_from' => now()->addMonths(3)->toDateString(),
        ], $admin, Request::create('/'));
    }

    public function test_fee_used_by_invoice_is_immutable_and_invoice_snapshot_is_preserved(): void
    {
        $ctx = $this->context();
        $admin = $this->adminLsp();
        $fee = CertificationFee::factory()->create([
            'scheme_id' => $ctx['scheme']->id,
            'mitra_id' => null,
            'fee_name' => 'Biaya Awal',
            'amount' => 900000,
            'effective_from' => now()->subDays(2)->toDateString(),
        ]);

        $invoices = app(InvoiceService::class);
        $invoice = $invoices->createDraft($ctx['registration'], [
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
        ], $admin, Request::create('/'));
        $invoice = $invoices->issue($invoice, $admin, Request::create('/'));

        $this->assertTrue($fee->refresh()->isUsed());
        $item = $invoice->items()->firstOrFail();
        $this->assertSame('900000.00', (string) $item->unit_price);
        $this->assertSame(900000.0, (float) $item->metadata['snapshot_amount']);

        $this->expectException(ValidationException::class);
        app(CertificationFeeService::class)->update($fee, [
            'scheme_id' => $ctx['scheme']->id,
            'fee_name' => 'Diubah',
            'amount' => 123456,
            'effective_from' => now()->subDays(2)->toDateString(),
        ], $admin, Request::create('/'));
    }

    public function test_invoice_number_is_unique_and_has_expected_format(): void
    {
        $ctx = $this->context();
        $admin = $this->adminLsp();
        CertificationFee::factory()->create([
            'scheme_id' => $ctx['scheme']->id,
            'amount' => 400000,
            'effective_from' => now()->subDay()->toDateString(),
        ]);

        $invoices = app(InvoiceService::class);
        $first = $invoices->createDraft($ctx['registration'], [], $admin, Request::create('/'));
        $second = $invoices->createDraft($ctx['registration'], [], $admin, Request::create('/'));

        $this->assertNotSame($first->invoice_number, $second->invoice_number);
        $this->assertMatchesRegularExpression('#^INV/\d{4}/\d{6}$#', $first->invoice_number);
        $this->assertDatabaseUnique('invoices', 'invoice_number');
    }

    public function test_invoice_lifecycle_records_history_and_snapshots_items(): void
    {
        $ctx = $this->context();
        $admin = $this->adminLsp();
        $fee = CertificationFee::factory()->create([
            'scheme_id' => $ctx['scheme']->id,
            'fee_name' => 'Tarif Sertifikasi',
            'amount' => 1000000,
            'effective_from' => now()->subDay()->toDateString(),
        ]);
        $invoices = app(InvoiceService::class);
        $invoice = $invoices->createDraft($ctx['registration'], [
            'discount_amount' => 100000,
            'additional_fee' => 50000,
        ], $admin, Request::create('/'));

        $this->assertSame(InvoiceStatus::Draft, $invoice->invoice_status);
        $this->assertSame(950000.0, (float) $invoice->total_amount);
        $this->assertSame(1, $invoice->items()->count());
        $this->assertSame('1000000.00', (string) $invoice->items()->first()->unit_price);

        $fee->forceFill(['amount' => 2000000])->save();
        $this->assertSame('1000000.00', (string) $invoice->items()->first()->unit_price);

        $invoices->updateDraft($invoice, [
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(10)->toDateString(),
            'notes' => 'Catatan uji',
        ], $admin, Request::create('/'));

        $issued = $invoices->issue($invoice, $admin, Request::create('/'));
        $this->assertSame(InvoiceStatus::Issued, $issued->invoice_status);
        $this->assertNotNull($issued->issued_at);
        $this->assertDatabaseHas('invoice_histories', ['invoice_id' => $invoice->id, 'action' => 'issued']);

        $cancelled = $invoices->cancel($issued, 'Pendaftaran dibatalkan', $admin, Request::create('/'));
        $this->assertSame(InvoiceStatus::Cancelled, $cancelled->invoice_status);
        $this->assertDatabaseHas('invoice_histories', ['invoice_id' => $invoice->id, 'action' => 'cancelled']);
    }

    public function test_registration_submit_auto_creates_draft_invoice_when_fee_available(): void
    {
        $ctx = $this->context();
        CertificationFee::factory()->create([
            'scheme_id' => $ctx['scheme']->id,
            'mitra_id' => $ctx['mitra']->id,
            'amount' => 650000,
            'effective_from' => now()->subDay()->toDateString(),
        ]);

        // Lengkapi profil asesi agar submit pendaftaran valid.
        $ctx['applicant']->forceFill([
            'nik' => '3273010101010001',
            'birth_place' => 'Bandung',
            'birth_date' => '1995-01-01',
            'gender' => 'L',
            'address' => 'Jl. Uji No. 1',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'village' => 'Dago',
            'postal_code' => '40135',
            'education_level' => 'SMA',
            'occupation' => 'Teknisi',
            'institution_name' => 'PT Uji',
            'position' => 'Teknisi',
            'phone' => '081234567890',
            'email' => 'asesi@example.test',
        ])->save();

        $draft = Registration::factory()->create([
            'applicant_id' => $ctx['applicant']->id,
            'scheme_id' => $ctx['scheme']->id,
            'mitra_id' => $ctx['mitra']->id,
            'tuk_id' => $ctx['tuk']->id,
            'status' => RegistrationStatus::Draft,
        ]);

        $submitted = app(RegistrationService::class)->submit($draft, $ctx['asesi'], Request::create('/'));

        $this->assertSame(RegistrationStatus::Submitted, $submitted->status);
        $invoice = Invoice::query()->where('registration_id', $submitted->id)->firstOrFail();
        $this->assertSame(InvoiceStatus::Draft, $invoice->invoice_status);
        $this->assertSame(650000.0, (float) $invoice->total_amount);
    }

    public function test_invoice_pdf_and_export_render_for_authorized_roles(): void
    {
        $ctx = $this->context();
        $admin = $this->adminLsp();
        $invoice = $this->createIssuedInvoice($ctx, $admin);

        $pdf = $this->actingAs($admin)->get(route('admin.invoices.pdf', $invoice));
        $pdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('content-type'));

        $print = $this->actingAs($admin)->get(route('admin.invoices.print', $invoice));
        $print->assertOk()->assertSee($invoice->invoice_number);

        $export = $this->actingAs($admin)->get(route('admin.invoices.export'));
        $export->assertOk();
        $this->assertStringContainsString($invoice->invoice_number, $export->streamedContent());

        $asesiResponse = $this->actingAs($ctx['asesi'])->get(route('admin.invoices.pdf', $invoice));
        $asesiResponse->assertForbidden();
    }

    public function test_invoice_and_payment_scoping_blocks_cross_mitra_and_other_asesi_idor(): void
    {
        $ctx = $this->context();
        $admin = $this->adminLsp();
        $invoice = $this->createIssuedInvoice($ctx, $admin);

        $otherMitra = Mitra::factory()->create();
        $adminMitraOther = User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => $otherMitra->id]);
        $otherMitraUser = User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => $ctx['mitra']->id]);

        $this->actingAs($adminMitraOther)->get(route('payments.my.invoices.show', $invoice))->assertForbidden();
        $this->actingAs($otherMitraUser)->get(route('payments.my.invoices.show', $invoice))->assertOk();

        $otherAsesiUser = User::factory()->withRole(UserRole::Asesi)->create();
        $otherApplicant = Applicant::factory()->create(['user_id' => $otherAsesiUser->id]);
        $otherReg = Registration::factory()->verified()->create([
            'applicant_id' => $otherApplicant->id,
            'scheme_id' => $ctx['scheme']->id,
        ]);
        $otherInvoice = Invoice::factory()->issued()->create([
            'registration_id' => $otherReg->id,
            'applicant_id' => $otherApplicant->id,
            'scheme_id' => $ctx['scheme']->id,
            'total_amount' => 500000,
            'subtotal' => 500000,
        ]);

        $this->actingAs($ctx['asesi'])->get(route('payments.my.invoices.show', $invoice))->assertOk();
        $this->actingAs($ctx['asesi'])->get(route('payments.my.invoices.show', $otherInvoice))->assertForbidden();
        $this->actingAs($ctx['asesi'])->get(route('admin.invoices.show', $invoice))->assertForbidden();

        $asesor = User::factory()->withRole(UserRole::Asesor)->create();
        $this->actingAs($asesor)->get(route('payments.my.invoices.index'))->assertForbidden();
    }

    public function test_pending_payment_is_recorded_but_excluded_from_invoice_paid(): void
    {
        $ctx = $this->context();
        $admin = $this->adminLsp();
        $invoice = $this->createIssuedInvoice($ctx, $admin);

        $payment = app(PaymentService::class)->create($invoice, [
            'payment_method' => PaymentMethod::BankTransfer->value,
            'amount' => 1000000,
            'payment_date' => now()->toDateString(),
        ], $admin, Request::create('/'));

        $this->assertSame(PaymentRecordStatus::Pending, $payment->payment_status);
        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertMatchesRegularExpression('#^PAY/\d{4}/\d{6}$#', $payment->payment_number);

        $invoice->refresh();
        $this->assertSame(InvoiceStatus::Issued, $invoice->invoice_status);
        $this->assertSame(0.0, $invoice->verifiedAmount());

        $dashboard = app(PaymentReportService::class)->dashboard($admin);
        $this->assertSame(0.0, $dashboard['collected']);
        $this->assertSame(1000000.0, $dashboard['pending']);
    }

    public function test_payment_proof_is_validated_stored_privately_with_safe_filename(): void
    {
        $ctx = $this->context();
        $admin = $this->adminLsp();
        $invoice = $this->createIssuedInvoice($ctx, $admin);

        $file = UploadedFile::fake()->image('../../bukti transfer rahasia.jpg');
        $payment = app(PaymentService::class)->create($invoice, [
            'payment_method' => PaymentMethod::BankTransfer->value,
            'amount' => 1000000,
            'payment_date' => now()->toDateString(),
            'proof' => $file,
        ], $ctx['asesi'], Request::create('/'));

        $this->assertSame(PaymentRecordStatus::Submitted, $payment->payment_status);
        $proof = $payment->proofs()->firstOrFail();
        $this->assertStringNotContainsString('..', $proof->storage_path);
        $this->assertStringContainsString('payment-proofs/', $proof->storage_path);
        $this->assertMatchesRegularExpression('#^[0-9a-f\-]{36}\.(jpg|jpeg|png|pdf)$#', basename($proof->storage_path));
        Storage::disk('local')->assertExists($proof->storage_path);

        $this->expectException(ValidationException::class);
        app(PaymentService::class)->create($invoice, [
            'payment_method' => PaymentMethod::BankTransfer->value,
            'amount' => 1000,
            'payment_date' => now()->toDateString(),
            'proof' => UploadedFile::fake()->create('malware.exe', 10, 'application/octet-stream'),
        ], $admin, Request::create('/'));
    }

    public function test_proof_download_is_limited_to_owner_and_authorized_admin(): void
    {
        $ctx = $this->context();
        $admin = $this->adminLsp();
        $invoice = $this->createIssuedInvoice($ctx, $admin);

        $payment = app(PaymentService::class)->create($invoice, [
            'payment_method' => PaymentMethod::BankTransfer->value,
            'amount' => 1000000,
            'payment_date' => now()->toDateString(),
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ], $ctx['asesi'], Request::create('/'));

        $proof = $payment->proofs()->firstOrFail();

        $this->actingAs($ctx['asesi'])
            ->get(route('payments.my.proof.download', [$payment, $proof]))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($admin)
            ->get(route('admin.payments.proof.download', [$payment, $proof]))
            ->assertOk();

        $otherUser = User::factory()->withRole(UserRole::Asesi)->create();
        $this->actingAs($otherUser)
            ->get(route('payments.my.proof.download', [$payment, $proof]))
            ->assertForbidden();

        auth()->logout();
        $this->get(route('payments.my.proof.download', [$payment, $proof]))->assertRedirect(route('login'));
    }

    public function test_payment_submission_requires_proof_and_moves_to_submitted(): void
    {
        $ctx = $this->context();
        $admin = $this->adminLsp();
        $invoice = $this->createIssuedInvoice($ctx, $admin);
        $payments = app(PaymentService::class);

        $payment = $payments->create($invoice, [
            'payment_method' => PaymentMethod::BankTransfer->value,
            'amount' => 1000000,
            'payment_date' => now()->toDateString(),
        ], $ctx['asesi'], Request::create('/'));

        try {
            $payments->submit($payment, $ctx['asesi'], Request::create('/'));
            $this->fail('Submit tanpa bukti seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('proof', $exception->errors());
        }

        $withProof = $payments->submitProof(
            $payment,
            UploadedFile::fake()->image('bukti.jpg'),
            $ctx['asesi'],
            Request::create('/'),
        );

        $this->assertSame(PaymentRecordStatus::Submitted, $withProof->payment_status);
        $this->assertDatabaseHas('payment_histories', ['payment_id' => $payment->id, 'action' => 'proof_uploaded']);
    }

    public function test_admin_verification_marks_invoice_paid_and_recalculation_is_audited(): void
    {
        $ctx = $this->context();
        $admin = $this->adminLsp();
        $invoice = $this->createIssuedInvoice($ctx, $admin);

        $payment = app(PaymentService::class)->create($invoice, [
            'payment_method' => PaymentMethod::BankTransfer->value,
            'amount' => 1000000,
            'payment_date' => now()->toDateString(),
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ], $ctx['asesi'], Request::create('/'));

        $verification = app(PaymentVerificationService::class);
        $verification->startReview($payment, $admin, Request::create('/'));

        $verified = $verification->verify($payment->refresh(), $admin, 'Sesuai mutasi bank', Request::create('/'));

        $this->assertSame(PaymentRecordStatus::Verified, $verified->payment_status);
        $this->assertSame(PaymentStatus::Paid, $verified->status);
        $this->assertSame((int) $admin->id, (int) $verified->verified_by);
        $this->assertSame(InvoiceStatus::Paid, $invoice->refresh()->invoice_status);
        $this->assertDatabaseHas('payment_histories', ['payment_id' => $payment->id, 'action' => 'verified']);
        $this->assertDatabaseHas('notifications', ['user_id' => $ctx['asesi']->id, 'type' => 'payment.verified']);
        $this->assertDatabaseHas('notifications', ['user_id' => $ctx['asesi']->id, 'type' => 'invoice.paid']);

        try {
            $verification->verify($payment->refresh(), $admin, null, Request::create('/'));
            $this->fail('Pembayaran terverifikasi tidak boleh diverifikasi dua kali.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }
    }

    public function test_payment_rejection_requires_reason_and_records_it(): void
    {
        $ctx = $this->context();
        $admin = $this->adminLsp();
        $invoice = $this->createIssuedInvoice($ctx, $admin);

        $payment = app(PaymentService::class)->create($invoice, [
            'payment_method' => PaymentMethod::BankTransfer->value,
            'amount' => 1000000,
            'payment_date' => now()->toDateString(),
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ], $ctx['asesi'], Request::create('/'));

        $verification = app(PaymentVerificationService::class);

        try {
            $verification->reject($payment, 'abc', $admin, Request::create('/'));
            $this->fail('Alasan penolakan pendek seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('rejection_reason', $exception->errors());
        }

        $rejected = $verification->reject($payment, 'Nominal transfer tidak sesuai', $admin, Request::create('/'));

        $this->assertSame(PaymentRecordStatus::Rejected, $rejected->payment_status);
        $this->assertSame('Nominal transfer tidak sesuai', $rejected->rejection_reason);
        $this->assertSame(InvoiceStatus::Issued, $invoice->refresh()->invoice_status);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $ctx['asesi']->id,
            'type' => 'payment.rejected',
        ]);

        $this->actingAs($admin)->post(route('admin.payments.reject', $payment), [
            'rejection_reason' => 'Penolakan kedua tidak valid karena status sudah ditolak',
        ])->assertSessionHasErrors('status');
    }

    public function test_non_admin_cannot_verify_or_reject_payments(): void
    {
        $ctx = $this->context();
        $admin = $this->adminLsp();
        $invoice = $this->createIssuedInvoice($ctx, $admin);

        $payment = app(PaymentService::class)->create($invoice, [
            'payment_method' => PaymentMethod::BankTransfer->value,
            'amount' => 1000000,
            'payment_date' => now()->toDateString(),
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ], $ctx['asesi'], Request::create('/'));

        $this->actingAs($ctx['asesi'])
            ->post(route('admin.payments.reject', $payment), ['rejection_reason' => 'Asesi tidak berwenang menolak'])
            ->assertForbidden();

        $this->actingAs($ctx['asesi'])
            ->post(route('admin.payments.verify', $payment))
            ->assertForbidden();

        $adminMitra = User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => $ctx['mitra']->id]);
        $this->actingAs($adminMitra)
            ->post(route('admin.payments.verify', $payment))
            ->assertForbidden();
        $this->actingAs($adminMitra)
            ->post(route('admin.payments.reject', $payment), ['rejection_reason' => 'Mitra tidak berwenang menolak'])
            ->assertForbidden();

        $adminTuk = User::factory()->withRole(UserRole::AdminTuk)->create(['tuk_id' => $ctx['tuk']->id]);
        $this->actingAs($adminTuk)
            ->post(route('admin.payments.verify', $payment))
            ->assertForbidden();
    }

    public function test_partial_payment_updates_invoice_and_respects_toggle_and_minimum(): void
    {
        $ctx = $this->context();
        $admin = $this->adminLsp();
        $invoice = $this->createIssuedInvoice($ctx, $admin);
        $payments = app(PaymentService::class);

        try {
            $payments->create($invoice, [
                'payment_method' => PaymentMethod::BankTransfer->value,
                'amount' => 50000,
                'payment_date' => now()->toDateString(),
            ], $admin, Request::create('/'));
            $this->fail('Pembayaran di bawah minimum seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('amount', $exception->errors());
        }

        $partial = $payments->create($invoice, [
            'payment_method' => PaymentMethod::BankTransfer->value,
            'amount' => 400000,
            'payment_date' => now()->toDateString(),
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ], $ctx['asesi'], Request::create('/'));

        app(PaymentVerificationService::class)->verify($partial, $admin, null, Request::create('/'));

        $invoice->refresh();
        $this->assertSame(InvoiceStatus::PartiallyPaid, $invoice->invoice_status);
        $this->assertSame(400000.0, $invoice->verifiedAmount());
        $this->assertSame(600000.0, $invoice->outstandingAmount());

        $settings = app(PaymentSettingService::class);
        $settings->update(['allow_partial' => false], $admin, Request::create('/'));

        try {
            $payments->create($invoice, [
                'payment_method' => PaymentMethod::BankTransfer->value,
                'amount' => 100000,
                'payment_date' => now()->toDateString(),
            ], $admin, Request::create('/'));
            $this->fail('Pembayaran sebagian nonaktif seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('amount', $exception->errors());
        }
    }

    public function test_overpayment_and_pending_reservation_are_prevented(): void
    {
        $ctx = $this->context();
        $admin = $this->adminLsp();
        $invoice = $this->createIssuedInvoice($ctx, $admin);
        $payments = app(PaymentService::class);

        try {
            $payments->create($invoice, [
                'payment_method' => PaymentMethod::BankTransfer->value,
                'amount' => 1500000,
                'payment_date' => now()->toDateString(),
            ], $admin, Request::create('/'));
            $this->fail('Overpayment seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('amount', $exception->errors());
        }

        $payments->create($invoice, [
            'payment_method' => PaymentMethod::BankTransfer->value,
            'amount' => 1000000,
            'payment_date' => now()->toDateString(),
        ], $ctx['asesi'], Request::create('/'));

        try {
            $payments->create($invoice, [
                'payment_method' => PaymentMethod::BankTransfer->value,
                'amount' => 100000,
                'payment_date' => now()->toDateString(),
            ], $admin, Request::create('/'));
            $this->fail('Dua pembayaran yang melampaui sisa tagihan seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('amount', $exception->errors());
        }
    }

    public function test_cash_payment_is_restricted_to_admin_lsp_and_setting(): void
    {
        $ctx = $this->context();
        $admin = $this->adminLsp();
        $invoice = $this->createIssuedInvoice($ctx, $admin);
        $payments = app(PaymentService::class);

        try {
            $payments->create($invoice, [
                'payment_method' => PaymentMethod::Cash->value,
                'amount' => 1000000,
                'payment_date' => now()->toDateString(),
            ], $ctx['asesi'], Request::create('/'));
            $this->fail('Asesi tidak boleh mencatat pembayaran tunai.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('payment_method', $exception->errors());
        }

        $cash = $payments->create($invoice, [
            'payment_method' => PaymentMethod::Cash->value,
            'amount' => 1000000,
            'payment_date' => now()->toDateString(),
        ], $admin, Request::create('/'));

        $this->assertSame(PaymentMethod::Cash, $cash->payment_method);
        $this->assertSame(PaymentRecordStatus::Submitted, $cash->payment_status);

        config(['sim_serti.payment_allow_cash' => false]);
        $setting = app(PaymentSettingService::class)->current();
        $setting->forceFill(['allow_cash' => false])->save();

        try {
            $payments->create($invoice, [
                'payment_method' => PaymentMethod::Cash->value,
                'amount' => 1000,
                'payment_date' => now()->toDateString(),
            ], $admin, Request::create('/'));
            $this->fail('Tunai nonaktif seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('payment_method', $exception->errors());
        }
    }

    public function test_cancellation_and_refund_preserve_history_and_verified_payment_is_immutable(): void
    {
        $ctx = $this->context();
        $admin = $this->adminLsp();
        $invoice = $this->createIssuedInvoice($ctx, $admin);
        $payments = app(PaymentService::class);
        $verification = app(PaymentVerificationService::class);

        $pending = $payments->create($invoice, [
            'payment_method' => PaymentMethod::BankTransfer->value,
            'amount' => 1000000,
            'payment_date' => now()->toDateString(),
        ], $ctx['asesi'], Request::create('/'));

        $cancelled = $payments->cancel($pending, 'Salah input nominal', $admin, Request::create('/'));
        $this->assertSame(PaymentRecordStatus::Cancelled, $cancelled->payment_status);
        $this->assertSame(PaymentStatus::Cancelled, $cancelled->status);

        // Buat invoice baru karena invoice lama masih issued dan pembayaran dibatalkan.
        $payment2 = $payments->create($invoice->refresh(), [
            'payment_method' => PaymentMethod::BankTransfer->value,
            'amount' => 1000000,
            'payment_date' => now()->toDateString(),
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ], $ctx['asesi'], Request::create('/'));

        $verified = $verification->verify($payment2, $admin, null, Request::create('/'));

        try {
            $payments->cancel($verified, 'Coba batalkan pembayaran verified', $admin, Request::create('/'));
            $this->fail('Pembayaran verified tidak boleh dibatalkan langsung.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }

        $refunded = $payments->refund($verified, 'Pengembalian dana uji', $admin, Request::create('/'));
        $this->assertSame(PaymentRecordStatus::Refunded, $refunded->payment_status);
        $this->assertSame(PaymentStatus::Refunded, $refunded->status);
        $this->assertSame(InvoiceStatus::Issued, $invoice->refresh()->invoice_status);

        $actions = PaymentHistory::query()->where('payment_id', $payment2->id)->pluck('action')->all();
        $this->assertContains('verified', $actions);
        $this->assertContains('refunded', $actions);
        $this->assertSame(PaymentHistory::query()->where('payment_id', $payment2->id)->count(), count(array_unique($actions)));
    }

    public function test_gateway_unconfigured_and_manual_gateway_payment_are_rejected(): void
    {
        $ctx = $this->context();
        $admin = $this->adminLsp();
        $invoice = $this->createIssuedInvoice($ctx, $admin);

        try {
            app(PaymentService::class)->create($invoice, [
                'payment_method' => PaymentMethod::PaymentGateway->value,
                'amount' => 1000000,
                'payment_date' => now()->toDateString(),
            ], $ctx['asesi'], Request::create('/'));
            $this->fail('Metode gateway manual seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('payment_method', $exception->errors());
        }

        config([
            'sim_serti.payment_gateway_driver' => 'null',
            'sim_serti.payment_webhook_secret' => null,
        ]);

        try {
            app(PaymentGatewayService::class)->initiate($invoice, $ctx['asesi'], Request::create('/'));
            $this->fail('Gateway belum dikonfigurasi seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('payment_gateway', $exception->errors());
        }
    }

    public function test_webhook_signature_verification_and_idempotency(): void
    {
        $ctx = $this->context();
        $admin = $this->adminLsp();
        $invoice = $this->createIssuedInvoice($ctx, $admin);

        config([
            'sim_serti.payment_gateway_driver' => 'configured',
            'sim_serti.payment_gateway_provider' => 'generic',
            'sim_serti.payment_webhook_secret' => 'webhook-secret-test',
        ]);

        $result = app(PaymentGatewayService::class)->initiate($invoice, $ctx['asesi'], Request::create('/'));
        $payment = $result['payment'];
        $transaction = $result['transaction'];
        $this->assertSame(PaymentRecordStatus::Pending, $payment->payment_status);
        $this->assertSame(InvoiceStatus::Issued, $invoice->refresh()->invoice_status);
        $this->assertInstanceOf(PaymentGatewayTransaction::class, $transaction);

        $payload = json_encode([
            'provider' => 'generic',
            'provider_transaction_id' => $transaction->provider_transaction_id,
            'payment_number' => $payment->payment_number,
            'status' => 'paid',
            'amount' => 1000000,
            'currency' => 'IDR',
        ], JSON_THROW_ON_ERROR);

        // Redirect browser tidak pernah menandai lunas: status masih pending.
        $this->assertSame(PaymentRecordStatus::Pending, $payment->refresh()->payment_status);

        $this->call('POST', route('payments.webhook', ['provider' => 'generic']), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYMENT_SIGNATURE' => 'invalid-signature',
        ], $payload)->assertStatus(401);

        $this->assertSame(PaymentRecordStatus::Pending, $payment->refresh()->payment_status);

        $signature = hash_hmac('sha256', $payload, 'webhook-secret-test');

        $response = $this->call('POST', route('payments.webhook', ['provider' => 'generic']), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYMENT_SIGNATURE' => $signature,
        ], $payload);

        $response->assertOk()->assertJsonPath('duplicate', false)->assertJsonPath('payment_status', 'verified');

        $payment->refresh();
        $invoice->refresh();
        $this->assertSame(PaymentRecordStatus::Verified, $payment->payment_status);
        $this->assertSame(PaymentStatus::Paid, $payment->status);
        $this->assertSame(InvoiceStatus::Paid, $invoice->invoice_status);
        $this->assertNotNull($transaction->refresh()->processed_at);
        $historyCount = PaymentHistory::query()->where('payment_id', $payment->id)->count();

        $duplicate = $this->call('POST', route('payments.webhook', ['provider' => 'generic']), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYMENT_SIGNATURE' => $signature,
        ], $payload);

        $duplicate->assertOk()->assertJsonPath('duplicate', true);
        $this->assertSame($historyCount, PaymentHistory::query()->where('payment_id', $payment->id)->count());

        $mismatchPayload = json_encode([
            'provider_transaction_id' => 'TX-MISMATCH-001',
            'payment_number' => $payment->payment_number,
            'status' => 'paid',
            'amount' => 999999,
        ], JSON_THROW_ON_ERROR);
        $mismatchSignature = hash_hmac('sha256', $mismatchPayload, 'webhook-secret-test');

        $this->call('POST', route('payments.webhook', ['provider' => 'generic']), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYMENT_SIGNATURE' => $mismatchSignature,
        ], $mismatchPayload)->assertStatus(422);
    }

    public function test_finance_dashboard_reports_and_export_are_scoped_and_accurate(): void
    {
        $ctx = $this->context();
        $admin = $this->adminLsp();
        $invoice = $this->createIssuedInvoice($ctx, $admin);

        $payment = app(PaymentService::class)->create($invoice, [
            'payment_method' => PaymentMethod::BankTransfer->value,
            'amount' => 1000000,
            'payment_date' => now()->toDateString(),
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ], $ctx['asesi'], Request::create('/'));
        app(PaymentVerificationService::class)->verify($payment, $admin, null, Request::create('/'));

        $dashboard = app(PaymentReportService::class)->dashboard($admin);
        $this->assertSame(1000000.0, $dashboard['invoiced']);
        $this->assertSame(1000000.0, $dashboard['collected']);
        $this->assertSame(0.0, $dashboard['outstanding']);
        $this->assertSame(1, $dashboard['verified_payments']);

        $this->actingAs($admin)->get(route('admin.finance.index'))->assertOk()->assertSee('Rp1.000.000');

        $export = $this->actingAs($admin)->get(route('admin.finance.export'));
        $export->assertOk();
        $this->assertStringContainsString($payment->payment_number, $export->streamedContent());

        $direktur = User::factory()->withRole(UserRole::Direktur)->create();
        $this->actingAs($direktur)->get(route('admin.finance.index'))->assertOk();
        $this->actingAs($direktur)->get(route('admin.finance.export'))->assertOk();

        $asesi = $ctx['asesi'];
        $this->actingAs($asesi)->get(route('admin.finance.index'))->assertForbidden();

        $mitraUser = User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => $ctx['mitra']->id]);
        $this->actingAs($mitraUser)->get(route('admin.finance.index'))->assertForbidden();
        $this->actingAs($mitraUser)->get(route('payments.my.invoices.index'))->assertOk()->assertSee($invoice->invoice_number);

        $otherMitra = Mitra::factory()->create();
        $otherUser = User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => $otherMitra->id]);
        $this->actingAs($otherUser)->get(route('payments.my.invoices.index'))->assertOk()->assertDontSee($invoice->invoice_number);
    }

    public function test_financial_actions_write_audit_logs_without_secrets_or_proof_contents(): void
    {
        $ctx = $this->context();
        $admin = $this->adminLsp();
        $invoice = $this->createIssuedInvoice($ctx, $admin);

        $payment = app(PaymentService::class)->create($invoice, [
            'payment_method' => PaymentMethod::BankTransfer->value,
            'amount' => 1000000,
            'payment_date' => now()->toDateString(),
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
            'transaction_reference' => 'TRX-SECRET-999',
        ], $ctx['asesi'], Request::create('/'));

        app(PaymentVerificationService::class)->verify($payment, $admin, null, Request::create('/'));

        $actions = AuditLog::query()->pluck('action')->all();
        $this->assertContains('invoice.created', $actions);
        $this->assertContains('invoice.issued', $actions);
        $this->assertContains('payment.created', $actions);
        $this->assertContains('payment.verified', $actions);

        $logs = AuditLog::query()->whereIn('action', ['payment.created', 'payment.verified'])->get();
        foreach ($logs as $log) {
            $encoded = json_encode($log->toArray());
            $this->assertStringNotContainsString('proof_path', (string) $encoded);
            $this->assertStringNotContainsString('password', strtolower((string) $encoded));
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function context(): array
    {
        $mitra = Mitra::factory()->create();
        $tuk = Tuk::factory()->create(['mitra_id' => $mitra->id]);
        $scheme = Scheme::factory()->create();

        $asesi = User::factory()->withRole(UserRole::Asesi)->create();
        $applicant = Applicant::factory()->create(['user_id' => $asesi->id]);

        $registration = Registration::factory()->verified()->create([
            'applicant_id' => $applicant->id,
            'scheme_id' => $scheme->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
        ]);

        return compact('mitra', 'tuk', 'scheme', 'asesi', 'applicant', 'registration');
    }

    private function adminLsp(): User
    {
        return User::factory()->withRole(UserRole::AdminLsp)->create();
    }

    /**
     * @param  array<string, mixed>  $ctx
     */
    private function createIssuedInvoice(array $ctx, User $actor, float $amount = 1000000): Invoice
    {
        $fee = CertificationFee::factory()->create([
            'scheme_id' => $ctx['scheme']->id,
            'fee_name' => 'Biaya Sertifikasi',
            'amount' => $amount,
            'effective_from' => now()->subDays(2)->toDateString(),
        ]);

        $invoices = app(InvoiceService::class);
        $invoice = $invoices->createDraft($ctx['registration'], [
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
        ], $actor, Request::create('/'));

        return $invoices->issue($invoice, $actor, Request::create('/'));
    }

    private function assertDatabaseUnique(string $table, string $column): void
    {
        $duplicates = DB::table($table)
            ->select($column)
            ->groupBy($column)
            ->havingRaw('COUNT(*) > 1')
            ->get();

        $this->assertCount(0, $duplicates);
    }
}
