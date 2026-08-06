<?php

namespace App\Listeners;

use App\Domain\Order\Events\OrderStatusChanged;
use App\Notifications\OrderStatusUpdatedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendOrderStatusChangedNotification implements ShouldQueue
{
    public bool $afterCommit = true;

    /**
     * 'placed' is handled by SendOrderPlacedNotification instead — this
     * listener only fires for every status AFTER that.
     */
    private const SKIP_STATUSES = ['placed', 'return_requested', 'closed'];

    public function handle(OrderStatusChanged $event): void
    {
        if (in_array($event->newStatus, self::SKIP_STATUSES, true)) {
            return;
        }

        $event->order->customer->notify(
            new OrderStatusUpdatedNotification($event->order, $event->newStatus)
        );
    }
}
