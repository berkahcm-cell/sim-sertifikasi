<?php

use App\Modules\Payments\Http\Controllers\PaymentWebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Webhook payment gateway (Sprint 21)
|--------------------------------------------------------------------------
|
| Ditempatkan pada grup API (tanpa sesi dan CSRF). Keaslian permintaan
| diverifikasi dari HMAC signature pada raw body; idempotensi dijaga oleh
| unique (provider, provider_transaction_id).
|
*/

Route::post('/payments/webhook/{provider?}', PaymentWebhookController::class)
    ->name('payments.webhook');
