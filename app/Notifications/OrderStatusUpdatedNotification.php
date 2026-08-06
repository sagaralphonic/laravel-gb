<?php

namespace App\Notifications;

use App\Domain\Order\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderStatusUpdatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public bool $afterCommit = true;

    /**
     * Human-friendly copy per status — keeps the mail template logic
     * out of the controller/service layer entirely.
     */
    private const STATUS_COPY = [
        'confirmed' => ['subject' => 'Payment Confirmed', 'line' => 'Your payment has been confirmed and your order is being prepared.'],
        'packed' => ['subject' => 'Order Packed', 'line' => 'Your plants have been carefully packed and are ready for dispatch.'],
        'shipped' => ['subject' => 'Order Shipped', 'line' => 'Your order is on its way to you.'],
        'out_for_delivery' => ['subject' => 'Out for Delivery', 'line' => 'Your order is out for delivery and should arrive today.'],
        'delivered' => ['subject' => 'Order Delivered', 'line' => 'Your order has been delivered. We hope your new plants thrive! Check the care guide on your product page for tips.'],
        'cancelled' => ['subject' => 'Order Cancelled', 'line' => 'Your order has been cancelled. Any payment made will be refunded shortly.'],
        'refunded' => ['subject' => 'Refund Processed', 'line' => 'Your refund has been processed.'],
        'replaced' => ['subject' => 'Replacement Order Confirmed', 'line' => 'A replacement is being arranged for your order.'],
    ];

    public function __construct(
        public readonly Order $order,
        public readonly string $newStatus,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $copy = self::STATUS_COPY[$this->newStatus]
            ?? ['subject' => 'Order Update', 'line' => 'There has been an update to your order.'];

        return (new MailMessage)
            ->subject("{$copy['subject']} — {$this->order->order_number}")
            ->greeting("Hi {$notifiable->name},")
            ->line($copy['line'])
            ->action('Track Order', url("/orders/{$this->order->id}"))
            ->line('Thank you for choosing GreenBasket!');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'order_id' => $this->order->id,
            'order_number' => $this->order->order_number,
            'status' => $this->newStatus,
            'message' => self::STATUS_COPY[$this->newStatus]['line'] ?? 'Your order status has changed.',
        ];
    }
}
