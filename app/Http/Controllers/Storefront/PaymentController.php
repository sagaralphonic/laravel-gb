<?php

namespace App\Http\Controllers\Storefront;

use App\Domain\Order\Models\Order;
use App\Domain\Payment\Services\PaymentService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService,
    ) {
    }

    /**
     * POST /orders/{order}/payment/initiate
     * Returns the gateway checkout data (order id, key, amount) the
     * frontend hands to the Razorpay/Stripe checkout widget.
     */
    public function initiate(Request $request, Order $order): JsonResponse
    {
        abort_if($order->customer_id !== $request->user()->id, 403);
        abort_if($order->payment_status === 'paid', 422, 'This order has already been paid.');

        $checkoutData = $this->paymentService->initiate($order);

        return response()->json($checkoutData);
    }

    /**
     * POST /orders/{order}/payment/confirm
     * Called by the frontend right after the checkout widget succeeds.
     */
    public function confirm(Request $request, Order $order): JsonResponse
    {
        abort_if($order->customer_id !== $request->user()->id, 403);

        $validated = $request->validate([
            'razorpay_order_id' => ['required', 'string'],
            'razorpay_payment_id' => ['required', 'string'],
            'razorpay_signature' => ['required', 'string'],
        ]);

        try {
            $payment = $this->paymentService->confirmFromCheckout($order->id, $validated);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Payment confirmed.',
            'payment_status' => $payment->status,
            'order_status' => $order->fresh()->status,
        ]);
    }
}
