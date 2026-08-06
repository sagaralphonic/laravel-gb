<?php

namespace App\Domain\Payment\Gateways;

use App\Domain\Order\Models\Order;
use App\Domain\Payment\Contracts\PaymentGatewayContract;
use Illuminate\Support\Facades\Http;

class RazorpayGateway implements PaymentGatewayContract
{
    private string $keyId;
    private string $keySecret;
    private string $webhookSecret;

    public function __construct()
    {
        $this->keyId = (string) config('services.razorpay.key');
        $this->keySecret = (string) config('services.razorpay.secret');
        $this->webhookSecret = (string) config('services.razorpay.webhook_secret');
    }

    public function createOrder(Order $order): array
    {
        // Razorpay expects the amount in the smallest currency unit (paise).
        $amountInPaise = (int) round($order->grand_total * 100);

        $response = Http::withBasicAuth($this->keyId, $this->keySecret)
            ->post('https://api.razorpay.com/v1/orders', [
                'amount' => $amountInPaise,
                'currency' => 'INR',
                'receipt' => $order->order_number,
                'notes' => [
                    'order_id' => $order->id,
                    'customer_id' => $order->customer_id,
                ],
            ])
            ->throw()
            ->json();

        return [
            'gateway' => 'razorpay',
            'gateway_order_id' => $response['id'],
            'amount' => $order->grand_total,
            'currency' => 'INR',
            'key' => $this->keyId, // public key, safe to expose to frontend
        ];
    }

    /**
     * Client-side checkout returns razorpay_order_id, razorpay_payment_id,
     * and razorpay_signature. This is an HMAC-SHA256 of
     * "{order_id}|{payment_id}" signed with the API secret.
     */
    public function verifyPaymentSignature(array $payload): bool
    {
        $expected = hash_hmac(
            'sha256',
            $payload['razorpay_order_id'].'|'.$payload['razorpay_payment_id'],
            $this->keySecret,
        );

        return hash_equals($expected, $payload['razorpay_signature'] ?? '');
    }

    /**
     * Webhooks use a SEPARATE secret from the checkout signature above,
     * configured in the Razorpay dashboard.
     */
    public function verifyWebhookSignature(string $rawBody, string $signatureHeader): bool
    {
        $expected = hash_hmac('sha256', $rawBody, $this->webhookSecret);

        return hash_equals($expected, $signatureHeader);
    }
}
