<?php

namespace App\Domain\Payment\Gateways;

use App\Domain\Order\Models\Order;
use App\Domain\Payment\Contracts\PaymentGatewayContract;

/**
 * Cash-on-delivery isn't a real gateway, but implementing the same
 * contract lets PaymentService treat it uniformly — no special-casing
 * scattered through the codebase.
 */
class CodGateway implements PaymentGatewayContract
{
    public function createOrder(Order $order): array
    {
        return [
            'gateway' => 'cod',
            'gateway_order_id' => null,
            'amount' => $order->grand_total,
            'currency' => 'INR',
            'key' => null,
        ];
    }

    public function verifyPaymentSignature(array $payload): bool
    {
        return true; // nothing to verify — no online transaction occurred
    }

    public function verifyWebhookSignature(string $rawBody, string $signatureHeader): bool
    {
        return true;
    }
}
