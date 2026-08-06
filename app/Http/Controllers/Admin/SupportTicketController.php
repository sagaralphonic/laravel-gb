<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Customer\Models\SupportTicket;
use App\Domain\Customer\Services\SupportTicketService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Admin support ticket queue (FR-21). Route-level middleware should
 * restrict this to customer_support_agent|store_admin|super_admin.
 */
class SupportTicketController extends Controller
{
    public function __construct(
        private readonly SupportTicketService $ticketService,
    ) {
    }

    /** GET /admin/support-tickets?status=open&priority=high */
    public function index(Request $request): JsonResponse
    {
        $tickets = SupportTicket::query()
            ->with(['customer', 'assignee', 'order'])
            ->when($request->filled('status'), fn ($q) => $q->status($request->string('status')))
            ->when($request->filled('priority'), fn ($q) => $q->where('priority', $request->string('priority')))
            ->when($request->filled('assigned_to'), fn ($q) => $q->where('assigned_to', $request->integer('assigned_to')))
            ->orderByRaw("FIELD(priority, 'urgent', 'high', 'normal', 'low')")
            ->latest()
            ->paginate(20);

        return response()->json($tickets);
    }

    public function show(SupportTicket $ticket): JsonResponse
    {
        return response()->json($ticket->load(['customer', 'assignee', 'order', 'replies.user']));
    }

    /** PATCH /admin/support-tickets/{ticket}/assign */
    public function assign(Request $request, SupportTicket $ticket): JsonResponse
    {
        $validated = $request->validate(['staff_user_id' => ['required', 'integer', 'exists:users,id']]);

        $this->ticketService->assign($ticket, $validated['staff_user_id']);

        return response()->json($ticket->fresh(['assignee']));
    }

    /** POST /admin/support-tickets/{ticket}/reply */
    public function reply(Request $request, SupportTicket $ticket): JsonResponse
    {
        $validated = $request->validate(['message' => ['required', 'string', 'max:2000']]);

        $this->ticketService->reply($ticket, $request->user()->id, $validated['message'], isStaffReply: true);

        return response()->json($ticket->fresh()->load('replies.user'));
    }

    /** PATCH /admin/support-tickets/{ticket}/resolve */
    public function resolve(SupportTicket $ticket): JsonResponse
    {
        $this->ticketService->resolve($ticket);

        return response()->json($ticket->fresh());
    }
}
