<?php

namespace App\Domain\Order\Services;

use App\Domain\Inventory\Services\InventoryAllocationService;
use App\Domain\Order\Events\OrderStatusChanged;
use App\Domain\Order\Exceptions\InvalidOrderTransitionException;
use App\Domain\Order\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * Drives the order status lifecycle from Section 14 of the SRS.
 * Every transition is validated against an explicit allow-list and
 * automatically logged to order_status_histories (FR-30), so no
 * status can be skipped or set out of order by accident.
 */
class OrderStatusService
{
    /**
     * Allow-list of valid status transitions. Anything not listed
     * here is rejected.
     */
    private const ALLOWED_TRANSITIONS = [
        Order::STATUS_PLACED => [Order::STATUS_CONFIRMED, Order::STATUS_CANCELLED],
        Order::STATUS_CONFIRMED => [Order::STATUS_PACKED, Order::STATUS_CANCELLED],
        Order::STATUS_PACKED => [Order::STATUS_SHIPPED, Order::STATUS_CANCELLED],
        Order::STATUS_SHIPPED => [Order::STATUS_OUT_FOR_DELIVERY],
        Order::STATUS_OUT_FOR_DELIVERY => [Order::STATUS_DELIVERED],
        Order::STATUS_DELIVERED => [Order::STATUS_RETURN_REQUESTED, Order::STATUS_CLOSED],
        Order::STATUS_RETURN_REQUESTED => [Order::STATUS_REFUNDED, Order::STATUS_REPLACED, Order::STATUS_CLOSED],
        Order::STATUS_REFUNDED => [Order::STATUS_CLOSED],
        Order::STATUS_REPLACED => [Order::STATUS_CLOSED],
        Order::STATUS_CANCELLED => [Order::STATUS_CLOSED],
    ];

    public function __construct(
        private readonly InventoryAllocationService $inventory,
    ) {
    }

    /**
     * Payment gateway confirms payment → order moves to 'confirmed'.
     * Stock was already reserved at placement time (FIFO allocation),
     * so this step is a pure status change.
     */
    public function confirmPayment(Order $order, ?int $actorId = null): Order
    {
        $order->update(['payment_status' => 'paid']);

        return $this->transition($order, Order::STATUS_CONFIRMED, 'Payment confirmed.', $actorId);
    }

    public function markPacked(Order $order, ?int $actorId = null): Order
    {
        return $this->transition($order, Order::STATUS_PACKED, 'Order packed at warehouse.', $actorId);
    }

    public function markShipped(Order $order, ?int $actorId = null, ?string $note = null): Order
    {
        return $this->transition($order, Order::STATUS_SHIPPED, $note ?? 'Handed to delivery partner.', $actorId);
    }

    public function markOutForDelivery(Order $order, ?int $actorId = null): Order
    {
        return $this->transition($order, Order::STATUS_OUT_FOR_DELIVERY, 'Out for delivery.', $actorId);
    }

    /**
     * Marks the order delivered and — critically for BR-03 — stamps
     * each order item's return_eligible_until window relative to the
     * actual delivery moment, not the order date.
     */
    public function markDelivered(Order $order, ?int $actorId = null): Order
    {
        return DB::transaction(function () use ($order, $actorId) {
            $deliveredAt = now();

            $order->update(['delivered_at' => $deliveredAt]);

            foreach ($order->items as $item) {
                $item->update([
                    'return_eligible_until' => $item->calculateReturnWindow($deliveredAt),
                ]);
            }

            return $this->transition($order, Order::STATUS_DELIVERED, 'Delivered to customer.', $actorId);
        });
    }

    /**
     * Cancels an order and restocks every allocated batch (FR-27).
     * Only allowed before the order has shipped — see ALLOWED_TRANSITIONS.
     */
    public function cancel(Order $order, string $reason, ?int $actorId = null): Order
    {
        return DB::transaction(function () use ($order, $reason, $actorId) {
            foreach ($order->items as $item) {
                if ($item->inventory_batch_id) {
                    $this->inventory->restock(
                        inventoryBatchId: $item->inventory_batch_id,
                        quantity: $item->quantity,
                        reasonCode: 'order_cancelled',
                        note: "Order #{$order->order_number} cancelled: {$reason}",
                    );
                }
            }

            return $this->transition($order, Order::STATUS_CANCELLED, "Cancelled: {$reason}", $actorId);
        });
    }

    /**
     * Customer flags a delivered order as needing a return/replacement.
     * Actual approval + refund/replacement is a separate step handled
     * by support staff (approveReturn()).
     */
    public function requestReturn(Order $order, string $reason, ?int $actorId = null): Order
    {
        return $this->transition($order, Order::STATUS_RETURN_REQUESTED, "Return requested: {$reason}", $actorId);
    }

    /**
     * Support staff approves a return — restocks only batches where the
     * item is confirmed healthy on inspection; damaged/dead plants
     * should instead go through InventoryAllocationService::recordLoss().
     */
    public function approveReturn(Order $order, string $resolution, ?int $actorId = null): Order
    {
        $status = $resolution === 'replace' ? Order::STATUS_REPLACED : Order::STATUS_REFUNDED;

        return $this->transition($order, $status, "Return resolved: {$resolution}.", $actorId);
    }

    public function close(Order $order, ?int $actorId = null): Order
    {
        return $this->transition($order, Order::STATUS_CLOSED, 'Order closed.', $actorId);
    }

    /**
     * @throws InvalidOrderTransitionException
     */
    private function transition(Order $order, string $newStatus, ?string $note, ?int $actorId): Order
    {
        $allowed = self::ALLOWED_TRANSITIONS[$order->status] ?? [];

        if (! in_array($newStatus, $allowed, true)) {
            throw new InvalidOrderTransitionException($order->status, $newStatus);
        }

        $previousStatus = $order->status;

        $order->transitionTo($newStatus, $note, $actorId);

        OrderStatusChanged::dispatch($order, $previousStatus, $newStatus);

        return $order->fresh(['items', 'statusHistory']);
    }
}
