<?php

namespace App\Listeners;

use App\Domain\Order\Events\OrderPlaced;
use App\Notifications\OrderPlacedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendOrderPlacedNotification implements ShouldQueue
{
    public bool $afterCommit = true;

    public function handle(OrderPlaced $event): void
    {
        $event->order->customer->notify(new OrderPlacedNotification($event->order));
    }
}
