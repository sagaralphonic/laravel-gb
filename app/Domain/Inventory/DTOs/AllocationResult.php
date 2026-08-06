<?php

namespace App\Domain\Inventory\DTOs;

/**
 * Represents a single batch-level allocation made while fulfilling
 * one order-item's requested quantity. An order item may end up split
 * across multiple batches if one batch alone can't cover the quantity.
 */
class AllocationResult
{
    public function __construct(
        public readonly int $inventoryBatchId,
        public readonly int $quantityAllocated,
    ) {
    }
}
