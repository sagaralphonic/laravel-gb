<?php

namespace App\Domain\Payment\Contracts;

use App\Domain\Order\Models\Order;

/**
 * Any payment gateway (Razorpay, Stripe, PayPal...) implements this,
 * so PaymentService never has to know which gateway is active —
 * satisfies Section 21's "multi-gateway fallback" and Section 29's
 * risk mitigation for gateway downtime.
 */
interface PaymentGatewayContract
{
    /**
     * Creates a payment intent/order on the gateway's side and returns
     * the data the frontend checkout widget needs (gateway order id,
     * public key, amount, currency).
     */
    public function createOrder(Order $order): array;

    /**
     * Verifies the signature the gateway sends back after checkout
     * completes client-side, before we trust "payment succeeded".
     */
    public function verifyPaymentSignature(array $payload): bool;

    /**
     * Verifies an async webhook's signature (server-to-server), which
     * uses a different secret/algorithm than the client-side callback.
     */
    public function verifyWebhookSignature(string $rawBody, string $signatureHeader): bool;
}
