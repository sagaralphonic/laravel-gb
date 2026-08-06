<?php

namespace App\Http\Controllers\Webhooks;

use App\Domain\Payment\Services\PaymentService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Public endpoint (no auth:sanctum, CSRF-exempt) — the gateway calls
 * this server-to-server. Must be added to CSRF exceptions in
 * bootstrap/app.php: ->withMiddleware(fn ($m) =>
 *     $m->validateCsrfTokens(except: ['webhooks/*']));
 */
class PaymentWebhookController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService,
    ) {
    }

    /** POST /webhooks/razorpay */
    public function razorpay(Request $request): JsonResponse
    {
        $rawBody = $request->getContent();
        $signature = $request->header('X-Razorpay-Signature', '');

        try {
            $this->paymentService->handleWebhook('razorpay', $rawBody, $signature);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }

        return response()->json(['status' => 'ok']);
    }
}
