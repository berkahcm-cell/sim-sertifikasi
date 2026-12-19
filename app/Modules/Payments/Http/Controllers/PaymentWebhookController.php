<?php

namespace App\Modules\Payments\Http\Controllers;

use App\Modules\Payments\Services\PaymentGatewayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Endpoint webhook payment gateway.
 *
 * Tidak memakai sesi/CSRF; keaslian permintaan hanya dibuktikan oleh HMAC
 * signature atas raw body. Browser redirect tidak pernah dipercaya untuk
 * menandai pembayaran lunas.
 */
class PaymentWebhookController extends Controller
{
    public function __construct(private readonly PaymentGatewayService $gateway) {}

    public function __invoke(Request $request, ?string $provider = null): JsonResponse
    {
        $payload = $request->getContent();
        $signature = $request->header('X-Payment-Signature') ?? $request->header('X-Signature');

        $result = $this->gateway->handleWebhook($payload, $signature, $provider, $request);

        return response()->json($result);
    }
}
