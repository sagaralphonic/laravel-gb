<?php

namespace App\Domain\Inventory\Services;

use App\Domain\Inventory\DTOs\AllocationResult;
use App\Domain\Inventory\Exceptions\InsufficientStockException;
use App\Domain\Inventory\Models\InventoryBatch;
use App\Domain\Inventory\Models\InventoryMovement;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Implements BR-02 (FIFO allocation) and FR-27 (auto stock deduction /
 * restock on order confirmation / cancellation).
 *
 * All methods run inside a DB transaction with row-level locking so
 * concurrent orders can never oversell the same batch.
 */
class InventoryAllocationService
{
    /**
     * Allocates the requested quantity for a product variant across one
     * or more healthy batches, oldest-received first (FIFO).
     *
     * @return Collection<int, AllocationResult>
     *
     * @throws InsufficientStockException
     */
    public function allocate(int $productVariantId, int $quantity, ?string $referenceType = null, ?int $referenceId = null): Collection
    {
        return DB::transaction(function () use ($productVariantId, $quantity, $referenceType, $referenceId) {
            $remaining = $quantity;
            $allocations = collect();

            // Lock candidate rows so two simultaneous orders can't both
            // read the same "available" quantity and oversell it.
            $batches = InventoryBatch::query()
                ->where('product_variant_id', $productVariantId)
                ->healthy()
                ->where('quantity_available', '>', 0)
                ->fifoOrder()
                ->lockForUpdate()
                ->get();

            foreach ($batches as $batch) {
                if ($remaining <= 0) {
                    break;
                }

                $takeFromThisBatch = min($batch->quantity_available, $remaining);

                $batch->decrement('quantity_available', $takeFromThisBatch);

                InventoryMovement::create([
                    'inventory_batch_id' => $batch->id,
                    'type' => 'sale_allocation',
                    'quantity' => -$takeFromThisBatch,
                    'reference_type' => $referenceType,
                    'reference_id' => $referenceId,
                    'created_by' => auth()->id(),
                ]);

                $allocations->push(new AllocationResult($batch->id, $takeFromThisBatch));

                $remaining -= $takeFromThisBatch;
            }

            if ($remaining > 0) {
                // Nothing is committed past this point — the whole
                // transaction rolls back, so partial allocations made
                // above in this call are undone automatically.
                $available = $quantity - $remaining;
                throw new InsufficientStockException($productVariantId, $quantity, $available);
            }

            return $allocations;
        });
    }

    /**
     * Restocks a previously allocated batch — used on order cancellation
     * or an approved return (FR-27).
     */
    public function restock(int $inventoryBatchId, int $quantity, string $reasonCode, ?string $note = null): void
    {
        DB::transaction(function () use ($inventoryBatchId, $quantity, $reasonCode, $note) {
            $batch = InventoryBatch::query()->lockForUpdate()->findOrFail($inventoryBatchId);

            $batch->increment('quantity_available', $quantity);

            InventoryMovement::create([
                'inventory_batch_id' => $batch->id,
                'type' => 'restock',
                'quantity' => $quantity,
                'reason_code' => $reasonCode,
                'note' => $note,
                'created_by' => auth()->id(),
            ]);
        });
    }

    /**
     * Records stock loss/damage — every adjustment requires a reason
     * code per BR-07. Does not restore quantity_available since the
     * stock is genuinely gone.
     */
    public function recordLoss(int $inventoryBatchId, int $quantity, string $reasonCode, ?string $note = null): void
    {
        DB::transaction(function () use ($inventoryBatchId, $quantity, $reasonCode, $note) {
            $batch = InventoryBatch::query()->lockForUpdate()->findOrFail($inventoryBatchId);

            $deduct = min($batch->quantity_available, $quantity);
            $batch->decrement('quantity_available', $deduct);

            InventoryMovement::create([
                'inventory_batch_id' => $batch->id,
                'type' => 'loss',
                'quantity' => -$deduct,
                'reason_code' => $reasonCode,
                'note' => $note,
                'created_by' => auth()->id(),
            ]);
        });
    }

    /**
     * Total sellable quantity for a variant across all healthy batches.
     * Used by the storefront to show "in stock" / "out of stock" state.
     */
    public function availableQuantity(int $productVariantId): int
    {
        return InventoryBatch::query()
            ->where('product_variant_id', $productVariantId)
            ->healthy()
            ->sum('quantity_available');
    }
}
