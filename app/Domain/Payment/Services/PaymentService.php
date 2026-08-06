<?php

namespace App\Domain\Payment\Services;

use App\Domain\Order\Models\Order;
use App\Domain\Order\Services\OrderStatusService;
use App\Domain\Payment\Contracts\PaymentGatewayContract;
use App\Domain\Payment\Gateways\CodGateway;
use App\Domain\Payment\Gateways\RazorpayGateway;
use App\Domain\Payment\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class PaymentService
{
    public function __construct(
        private readonly OrderStatusService $orderStatus,
    ) {
    }

    /**
     * Creates a Payment record and, for online methods, a gateway
     * order — returns the checkout data the frontend widget needs.
     */
    public function initiate(Order $order): array
    {
        $gateway = $this->resolveGateway($order->payment_method);
        $gatewayData = $gateway->createOrder($order);

        Payment::create([
            'order_id' => $order->id,
            'gateway' => $gatewayData['gateway'],
            'gateway_order_id' => $gatewayData['gateway_order_id'],
            'amount' => $order->grand_total,
            'currency' => $gatewayData['currency'],
            'status' => $order->payment_method === 'cod' ? 'pending' : 'initiated',
        ]);

        return $gatewayData;
    }

    /**
     * Called from the frontend right after the checkout widget
     * completes, with razorpay_order_id / razorpay_payment_id /
     * razorpay_signature (or the equivalent for another gateway).
     */
    public function confirmFromCheckout(int $orderId, array $payload): Payment
    {
        return DB::transaction(function () use ($orderId, $payload) {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $payment = Payment::query()
                ->where('order_id', $order->id)
                ->latest()
                ->firstOrFail();

            $gateway = $this->resolveGateway($order->payment_method);

            if (! $gateway->verifyPaymentSignature($payload)) {
                $payment->update(['status' => 'failed', 'raw_response' => $payload]);

                throw new RuntimeException('Payment signature verification failed.');
            }

            $payment->update([
                'gateway_payment_id' => $payload['razorpay_payment_id'] ?? null,
                'gateway_signature' => $payload['razorpay_signature'] ?? null,
                'status' => 'paid',
                'raw_response' => $payload,
            ]);

            $this->orderStatus->confirmPayment($order);

            return $payment->fresh();
        });
    }

    /**
     * Handles the gateway's async server-to-server webhook — the
     * source of truth in case the client-side callback above never
     * fires (browser closed, network drop, etc).
     */
    public function handleWebhook(string $gateway, string $rawBody, string $signatureHeader): void
    {
        $gatewayImpl = $this->resolveGatewayByName($gateway);

        if (! $gatewayImpl->verifyWebhookSignature($rawBody, $signatureHeader)) {
            Log::warning('Payment webhook signature mismatch.', ['gateway' => $gateway]);

            throw new RuntimeException('Invalid webhook signature.');
        }

        $payload = json_decode($rawBody, true);
        $event = $payload['event'] ?? null;
        $gatewayOrderId = $payload['payload']['payment']['entity']['order_id'] ?? null;

        if (! $gatewayOrderId) {
            return;
        }

        $payment = Payment::query()->where('gateway_order_id', $gatewayOrderId)->first();

        if (! $payment || $payment->status === 'paid') {
            return; // unknown payment, or already processed via the checkout callback
        }

        DB::transaction(function () use ($payment, $event, $payload) {
            if ($event === 'payment.captured') {
                $payment->update(['status' => 'paid', 'raw_response' => $payload]);
                $this->orderStatus->confirmPayment($payment->order);
            } elseif ($event === 'payment.failed') {
                $payment->update(['status' => 'failed', 'raw_response' => $payload]);
            }
        });
    }

    private function resolveGateway(string $paymentMethod): PaymentGatewayContract
    {
        return $paymentMethod === 'cod'
            ? app(CodGateway::class)
            : app(RazorpayGateway::class);
    }

    private function resolveGatewayByName(string $gateway): PaymentGatewayContract
    {
        return match ($gateway) {
            'razorpay' => app(RazorpayGateway::class),
            'cod' => app(CodGateway::class),
            default => throw new RuntimeException("Unsupported gateway: {$gateway}"),
        };
    }
}
