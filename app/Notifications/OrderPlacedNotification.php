<?php

namespace App\Notifications;

use App\Domain\Order\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderPlacedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    // Ensures the queued job is only dispatched after the DB transaction
    // that created the order actually commits — otherwise the customer
    // could get a "confirmed" email for an order that then rolls back.
    public bool $afterCommit = true;

    public function __construct(
        public readonly Order $order,
    ) {
    }

    public function via(object $notifiable): array
    {
        // 'sms' channel would be added here once a Twilio/MSG91 driver
        // is wired up — see SRS Section 21 tech stack.
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Order Confirmed — {$this->order->order_number}")
            ->greeting("Hi {$notifiable->name},")
            ->line("Thanks for shopping with GreenBasket! We've received your order {$this->order->order_number}.")
            ->line("Order total: ₹{$this->order->grand_total}")
            ->line('We\'ll notify you as your plants are packed and on their way.')
            ->action('View Order', url("/orders/{$this->order->id}"))
            ->line('Thank you for choosing GreenBasket!');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'order_id' => $this->order->id,
            'order_number' => $this->order->order_number,
            'message' => "Your order {$this->order->order_number} has been placed.",
        ];
    }
}
