<?php

namespace App\Domain\Customer\Services;

use App\Domain\Customer\Models\SupportTicket;
use Illuminate\Support\Str;

class SupportTicketService
{
    public function create(int $customerId, string $subject, string $message, ?int $orderId = null): SupportTicket
    {
        return SupportTicket::create([
            'ticket_number' => $this->generateTicketNumber(),
            'customer_id' => $customerId,
            'order_id' => $orderId,
            'subject' => $subject,
            'message' => $message,
            'status' => 'open',
        ]);
    }

    /**
     * Adds a reply and auto-manages ticket status: a staff reply moves
     * an 'open' ticket to 'in_progress'; a customer reply on a
     * 'resolved' ticket reopens it — nobody has to remember to do
     * this manually.
     */
    public function reply(SupportTicket $ticket, int $userId, string $message, bool $isStaffReply): void
    {
        $ticket->replies()->create([
            'user_id' => $userId,
            'is_staff_reply' => $isStaffReply,
            'message' => $message,
        ]);

        if ($isStaffReply && $ticket->status === 'open') {
            $ticket->update(['status' => 'in_progress']);
        } elseif (! $isStaffReply && $ticket->status === 'resolved') {
            $ticket->update(['status' => 'open', 'resolved_at' => null]);
        }
    }

    public function assign(SupportTicket $ticket, int $staffUserId): void
    {
        $ticket->update(['assigned_to' => $staffUserId, 'status' => 'in_progress']);
    }

    public function resolve(SupportTicket $ticket): void
    {
        $ticket->update(['status' => 'resolved', 'resolved_at' => now()]);
    }

    private function generateTicketNumber(): string
    {
        return 'TKT-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));
    }
}
