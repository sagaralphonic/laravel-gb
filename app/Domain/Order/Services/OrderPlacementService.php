<?php

namespace App\Domain\Order\Services;

use App\Domain\Catalog\Models\ProductVariant;
use App\Domain\Inventory\Exceptions\InsufficientStockException;
use App\Domain\Inventory\Services\InventoryAllocationService;
use App\Domain\Order\DTOs\CartItemData;
use App\Domain\Order\Events\OrderPlaced;
use App\Domain\Order\Models\Order;
use App\Domain\Order\Models\OrderItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Orchestrates order creation: validates the cart, calculates totals,
 * allocates inventory via FIFO, and persists the order atomically.
 *
 * If ANY item can't be fully allocated, the entire order — including
 * the Order row and any items already allocated in this same call —
 * is rolled back, so the customer never ends up with a half-fulfilled
 * order or "stuck" reserved stock.
 */
class OrderPlacementService
{
    public function __construct(
        private readonly InventoryAllocationService $inventory,
    ) {
    }

    /**
     * @param  Collection<int, CartItemData>  $cartItems
     *
     * @throws InsufficientStockException
     */
    public function place(
        int $customerId,
        Collection $cartItems,
        int $shippingAddressId,
        ?string $deliverySlot,
        string $paymentMethod,
        float $shippingCharge = 0,
        float $taxTotal = 0,
        float $discountTotal = 0,
    ): Order {
        return DB::transaction(function () use (
            $customerId, $cartItems, $shippingAddressId, $deliverySlot,
            $paymentMethod, $shippingCharge, $taxTotal, $discountTotal
        ) {
            $variants = $this->loadVariants($cartItems);
            $subtotal = $this->calculateSubtotal($cartItems, $variants);
            $grandTotal = $subtotal - $discountTotal + $shippingCharge + $taxTotal;

            $order = Order::create([
                'order_number' => $this->generateOrderNumber(),
                'customer_id' => $customerId,
                'status' => Order::STATUS_PLACED,
                'payment_status' => 'pending',
                'payment_method' => $paymentMethod,
                'subtotal' => $subtotal,
                'discount_total' => $discountTotal,
                'shipping_charge' => $shippingCharge,
                'tax_total' => $taxTotal,
                'grand_total' => $grandTotal,
                'shipping_address_id' => $shippingAddressId,
                'delivery_slot' => $deliverySlot,
                'placed_at' => now(),
            ]);

            $order->statusHistory()->create([
                'status' => Order::STATUS_PLACED,
                'note' => 'Order placed by customer.',
                'changed_by' => $customerId,
            ]);

            foreach ($cartItems as $item) {
                $this->allocateAndCreateOrderItems($order, $item, $variants[$item->productVariantId]);
            }

            $order = $order->fresh(['items', 'statusHistory']);

            OrderPlaced::dispatch($order);

            return $order;
        });
    }

    /**
     * @return \Illuminate\Support\Collection<int, ProductVariant>
     */
    private function loadVariants(Collection $cartItems): Collection
    {
        $ids = $cartItems->pluck('productVariantId');

        $variants = ProductVariant::query()
            ->with('product.category')
            ->whereIn('id', $ids)
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        $missing = $ids->diff($variants->keys());

        if ($missing->isNotEmpty()) {
            throw new \RuntimeException(
                'One or more items in your cart are no longer available: '.$missing->implode(', ')
            );
        }

        return $variants;
    }

    private function calculateSubtotal(Collection $cartItems, Collection $variants): float
    {
        return (float) $cartItems->sum(
            fn (CartItemData $item) => $variants[$item->productVariantId]->price * $item->quantity
        );
    }

    /**
     * Allocates stock for one cart line via FIFO and writes one
     * order_item row per batch the allocation was split across.
     */
    private function allocateAndCreateOrderItems(Order $order, CartItemData $item, ProductVariant $variant): void
    {
        $isPerishable = (bool) ($variant->product->category->is_perishable ?? true);

        $allocations = $this->inventory->allocate(
            productVariantId: $variant->id,
            quantity: $item->quantity,
            referenceType: Order::class,
            referenceId: $order->id,
        );

        foreach ($allocations as $allocation) {
            OrderItem::create([
                'order_id' => $order->id,
                'product_variant_id' => $variant->id,
                'inventory_batch_id' => $allocation->inventoryBatchId,
                'quantity' => $allocation->quantityAllocated,
                'unit_price' => $variant->price,
                'total_price' => $variant->price * $allocation->quantityAllocated,
                'is_perishable' => $isPerishable,
                // return_eligible_until is set later, once the item is
                // actually delivered — see OrderItem::calculateReturnWindow()
                // and the delivery-confirmation step.
            ]);
        }
    }

    private function generateOrderNumber(): string
    {
        return 'GB-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
    }
}
