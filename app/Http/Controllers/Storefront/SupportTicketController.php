<?php

namespace App\Http\Controllers\Storefront;

use App\Domain\Customer\Models\SupportTicket;
use App\Domain\Customer\Services\SupportTicketService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupportTicketController extends Controller
{
    public function __construct(
        private readonly SupportTicketService $ticketService,
    ) {
    }

    /** GET /support-tickets — customer's own tickets */
    public function index(Request $request): JsonResponse
    {
        $tickets = $request->user()
            ->supportTickets()
            ->latest()
            ->paginate(15);

        return response()->json($tickets);
    }

    /** POST /support-tickets */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:2000'],
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
        ]);

        // If an order is referenced, make sure it actually belongs to this customer.
        if (! empty($validated['order_id'])) {
            $ownsOrder = $request->user()->orders()->whereKey($validated['order_id'])->exists();
            abort_unless($ownsOrder, 403, 'This order does not belong to you.');
        }

        $ticket = $this->ticketService->create(
            $request->user()->id,
            $validated['subject'],
            $validated['message'],
            $validated['order_id'] ?? null,
        );

        return response()->json($ticket, 201);
    }

    /** GET /support-tickets/{ticket} */
    public function show(Request $request, SupportTicket $ticket): JsonResponse
    {
        $this->authorizeOwnership($request, $ticket);

        return response()->json($ticket->load('replies.user', 'order'));
    }

    /** POST /support-tickets/{ticket}/reply */
    public function reply(Request $request, SupportTicket $ticket): JsonResponse
    {
        $this->authorizeOwnership($request, $ticket);

        $validated = $request->validate(['message' => ['required', 'string', 'max:2000']]);

        $this->ticketService->reply($ticket, $request->user()->id, $validated['message'], isStaffReply: false);

        return response()->json($ticket->fresh()->load('replies.user'));
    }

    private function authorizeOwnership(Request $request, SupportTicket $ticket): void
    {
        abort_if($ticket->customer_id !== $request->user()->id, 403, 'This ticket does not belong to you.');
    }
}
