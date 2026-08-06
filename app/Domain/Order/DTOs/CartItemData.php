<?php

namespace App\Domain\Order\DTOs;

/**
 * Represents one line the customer wants to buy, as submitted from
 * the cart at checkout time.
 */
class CartItemData
{
    public function __construct(
        public readonly int $productVariantId,
        public readonly int $quantity,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            productVariantId: (int) $data['product_variant_id'],
            quantity: (int) $data['quantity'],
        );
    }
}
