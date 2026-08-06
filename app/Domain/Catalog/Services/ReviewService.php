<?php

namespace App\Domain\Catalog\Services;

use App\Domain\Catalog\Models\Review;
use App\Domain\Order\Models\Order;
use App\Domain\Order\Models\OrderItem;
use RuntimeException;

/**
 * Enforces FR-11 with a verified-purchase requirement: Phase 1 only
 * allows reviews from customers who actually received the product,
 * which keeps review quality high and prevents review-bombing.
 */
class ReviewService
{
    /**
     * Finds a delivered/closed order item for this product+customer
     * that hasn't been reviewed yet, or throws if none exists.
     */
    public function findEligibleOrderItem(int $customerId, int $productId): OrderItem
    {
        $orderItem = OrderItem::query()
            ->whereHas('productVariant', fn ($q) => $q->where('product_id', $productId))
            ->whereHas('order', function ($q) use ($customerId) {
                $q->where('customer_id', $customerId)
                    ->whereIn('status', [Order::STATUS_DELIVERED, Order::STATUS_CLOSED]);
            })
            ->whereDoesntHave('review')
            ->first();

        if (! $orderItem) {
            throw new RuntimeException(
                'You can only review products from orders that have been delivered to you, and only once per product.'
            );
        }

        return $orderItem;
    }

    public function submit(int $customerId, int $productId, int $rating, ?string $title, ?string $comment): Review
    {
        $orderItem = $this->findEligibleOrderItem($customerId, $productId);

        return Review::create([
            'product_id' => $productId,
            'customer_id' => $customerId,
            'order_item_id' => $orderItem->id,
            'rating' => $rating,
            'title' => $title,
            'comment' => $comment,
            'is_approved' => false, // enters moderation queue
        ]);
    }

    public function approve(Review $review): Review
    {
        $review->update(['is_approved' => true, 'approved_at' => now()]);

        return $review->fresh();
    }

    public function reject(Review $review, string $reason): Review
    {
        $review->update(['is_approved' => false]);
        // In a fuller implementation this would notify the customer
        // with $reason via the Notifications module.

        return $review->fresh();
    }
}
