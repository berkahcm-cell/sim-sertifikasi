<?php

use App\Modules\Payments\Http\Controllers\Admin\CertificationFeeController;
use App\Modules\Payments\Http\Controllers\Admin\InvoiceController;
use App\Modules\Payments\Http\Controllers\Admin\PaymentController;
use App\Modules\Payments\Http\Controllers\Admin\PaymentReportController;
use App\Modules\Payments\Http\Controllers\Admin\PaymentSettingController;
use App\Modules\Payments\Http\Controllers\My\MyInvoiceController;
use App\Modules\Payments\Http\Controllers\My\MyPaymentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Pembayaran, Invoice, dan Tarif Sertifikasi (Sprint 21)
|--------------------------------------------------------------------------
|
| Setiap endpoint memakai middleware permission, policy, dan query scoping
| DataScope. Webhook gateway berada di routes/api.php (tanpa sesi/CSRF).
|
*/

Route::middleware(['auth', 'role:superadmin|admin_lsp|direktur|admin_mitra|admin_tuk'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::prefix('certification-fees')
            ->name('certification-fees.')
            ->group(function (): void {
                Route::get('/', [CertificationFeeController::class, 'index'])
                    ->middleware('permission:certification-fees.view')->name('index');
                Route::get('/create', [CertificationFeeController::class, 'create'])
                    ->middleware('permission:certification-fees.create')->name('create');
                Route::post('/', [CertificationFeeController::class, 'store'])
                    ->middleware('permission:certification-fees.create')->name('store');
                Route::get('/{certificationFee}/edit', [CertificationFeeController::class, 'edit'])
                    ->whereNumber('certificationFee')->middleware('permission:certification-fees.update')->name('edit');
                Route::put('/{certificationFee}', [CertificationFeeController::class, 'update'])
                    ->whereNumber('certificationFee')->middleware('permission:certification-fees.update')->name('update');
                Route::post('/{certificationFee}/deactivate', [CertificationFeeController::class, 'deactivate'])
                    ->whereNumber('certificationFee')->middleware('permission:certification-fees.deactivate')->name('deactivate');
                Route::post('/{certificationFee}/activate', [CertificationFeeController::class, 'activate'])
                    ->whereNumber('certificationFee')->middleware('permission:certification-fees.deactivate')->name('activate');
                Route::delete('/{certificationFee}', [CertificationFeeController::class, 'destroy'])
                    ->whereNumber('certificationFee')->middleware('permission:certification-fees.deactivate')->name('destroy');
            });

        Route::get('/payment-settings', [PaymentSettingController::class, 'edit'])
            ->middleware('permission:payment-settings.view')->name('payment-settings.edit');
        Route::put('/payment-settings', [PaymentSettingController::class, 'update'])
            ->middleware('permission:payment-settings.update')->name('payment-settings.update');

        Route::prefix('invoices')->name('invoices.')->group(function (): void {
            Route::get('/', [InvoiceController::class, 'index'])
                ->middleware('permission:invoices.view')->name('index');
            Route::get('/export', [InvoiceController::class, 'export'])
                ->middleware('permission:invoices.export')->name('export');
            Route::get('/create', [InvoiceController::class, 'create'])
                ->middleware('permission:invoices.create')->name('create');
            Route::post('/', [InvoiceController::class, 'store'])
                ->middleware('permission:invoices.create')->name('store');
            Route::get('/{invoice}', [InvoiceController::class, 'show'])
                ->whereNumber('invoice')->middleware('permission:invoices.view')->name('show');
            Route::get('/{invoice}/edit', [InvoiceController::class, 'edit'])
                ->whereNumber('invoice')->middleware('permission:invoices.update')->name('edit');
            Route::put('/{invoice}', [InvoiceController::class, 'update'])
                ->whereNumber('invoice')->middleware('permission:invoices.update')->name('update');
            Route::post('/{invoice}/issue', [InvoiceController::class, 'issue'])
                ->whereNumber('invoice')->middleware('permission:invoices.issue')->name('issue');
            Route::post('/{invoice}/cancel', [InvoiceController::class, 'cancel'])
                ->whereNumber('invoice')->middleware('permission:invoices.cancel')->name('cancel');
            Route::get('/{invoice}/print', [InvoiceController::class, 'print'])
                ->whereNumber('invoice')->middleware('permission:invoices.print')->name('print');
            Route::get('/{invoice}/pdf', [InvoiceController::class, 'pdf'])
                ->whereNumber('invoice')->middleware('permission:invoices.print')->name('pdf');
        });

        Route::prefix('payments')->name('payments.')->group(function (): void {
            Route::get('/', [PaymentController::class, 'index'])
                ->middleware('permission:payments.view')->name('index');
            Route::get('/export', [PaymentController::class, 'export'])
                ->middleware('permission:payments.export')->name('export');
            Route::get('/create', [PaymentController::class, 'create'])
                ->middleware('permission:payments.create')->name('create');
            Route::post('/', [PaymentController::class, 'store'])
                ->middleware('permission:payments.create')->name('store');
            Route::get('/{payment}', [PaymentController::class, 'show'])
                ->whereNumber('payment')->middleware('permission:payments.view')->name('show');
            Route::post('/{payment}/review/start', [PaymentController::class, 'startReview'])
                ->whereNumber('payment')->middleware('permission:payments.verify')->name('review.start');
            Route::post('/{payment}/verify', [PaymentController::class, 'verify'])
                ->whereNumber('payment')->middleware('permission:payments.verify')->name('verify');
            Route::post('/{payment}/reject', [PaymentController::class, 'reject'])
                ->whereNumber('payment')->middleware('permission:payments.reject')->name('reject');
            Route::post('/{payment}/cancel', [PaymentController::class, 'cancel'])
                ->whereNumber('payment')->middleware('permission:payments.cancel')->name('cancel');
            Route::post('/{payment}/refund', [PaymentController::class, 'refund'])
                ->whereNumber('payment')->middleware('permission:payments.refund')->name('refund');
            Route::get('/{payment}/proof/{proof}/download', [PaymentController::class, 'downloadProof'])
                ->whereNumber('payment')->whereNumber('proof')->middleware('permission:payments.view')->name('proof.download');
            Route::get('/{payment}/receipt', [PaymentController::class, 'receipt'])
                ->whereNumber('payment')->middleware('permission:payments.print')->name('receipt');
            Route::get('/{payment}/receipt/pdf', [PaymentController::class, 'receiptPdf'])
                ->whereNumber('payment')->middleware('permission:payments.print')->name('receipt.pdf');
        });

        Route::get('/keuangan', [PaymentReportController::class, 'index'])
            ->middleware('permission:payment-reports.view')->name('finance.index');
        Route::get('/keuangan/export', [PaymentReportController::class, 'export'])
            ->middleware('permission:payment-reports.export')->name('finance.export');
    });

Route::middleware(['auth'])
    ->prefix('payments/my')
    ->name('payments.my.')
    ->group(function (): void {
        Route::get('/invoices', [MyInvoiceController::class, 'index'])
            ->middleware('permission:invoices.view')->name('invoices.index');
        Route::get('/invoices/{invoice}', [MyInvoiceController::class, 'show'])
            ->whereNumber('invoice')->middleware('permission:invoices.view')->name('invoices.show');
        Route::post('/invoices/{invoice}/payments', [MyPaymentController::class, 'store'])
            ->whereNumber('invoice')->middleware('permission:payments.submit')->name('payments.store');
        Route::post('/invoices/{invoice}/gateway', [MyPaymentController::class, 'initiateGateway'])
            ->whereNumber('invoice')->middleware('permission:payments.submit')->name('gateway.initiate');

        Route::get('/', [MyPaymentController::class, 'index'])
            ->middleware('permission:payments.view')->name('index');
        Route::get('/{payment}', [MyPaymentController::class, 'show'])
            ->whereNumber('payment')->middleware('permission:payments.view')->name('show');
        Route::post('/{payment}/submit', [MyPaymentController::class, 'submit'])
            ->whereNumber('payment')->middleware('permission:payments.submit')->name('submit');
        Route::post('/{payment}/proof', [MyPaymentController::class, 'uploadProof'])
            ->whereNumber('payment')->middleware('permission:payments.submit')->name('proof.upload');
        Route::get('/{payment}/proof/{proof}/download', [MyPaymentController::class, 'downloadProof'])
            ->whereNumber('payment')->whereNumber('proof')->middleware('permission:payments.view')->name('proof.download');
        Route::get('/{payment}/receipt', [MyPaymentController::class, 'receipt'])
            ->whereNumber('payment')->middleware('permission:payments.print')->name('receipt');
        Route::get('/{payment}/receipt/pdf', [MyPaymentController::class, 'receiptPdf'])
            ->whereNumber('payment')->middleware('permission:payments.print')->name('receipt.pdf');
    });
