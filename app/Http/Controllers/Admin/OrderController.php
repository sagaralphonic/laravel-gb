<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Order\Exceptions\InvalidOrderTransitionException;
use App\Domain\Order\Models\Order;
use App\Domain\Order\Services\OrderStatusService;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Admin-facing order management (FR-19). Route-level middleware
 * (e.g. ->middleware('role:store_admin|customer_support_agent'))
 * should restrict access — see Section 10 permission matrix.
 */
class OrderController extends Controller
{
    public function __construct(
        private readonly OrderStatusService $orderStatus,
    ) {
    }

    /** GET /admin/orders — filterable order queue. */
    public function index(Request $request): JsonResponse
    {
        $orders = Order::query()
            ->with('customer')
            ->when($request->filled('status'), fn ($q) => $q->status($request->string('status')))
            ->latest('placed_at')
            ->paginate(20);

        return OrderResource::collection($orders)->response();
    }

    public function show(Order $order): JsonResponse
    {
        return (new OrderResource($order->load(['items', 'statusHistory', 'customer'])))->response();
    }

    /**
     * PATCH /admin/orders/{order}/status
     * Single endpoint for all forward transitions — the target action
     * is picked from the allow-list inside OrderStatusService, so an
     * invalid jump (e.g. placed -> delivered) is rejected there.
     */
    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'string', 'in:confirm_payment,pack,ship,out_for_delivery,deliver,cancel'],
            'note' => ['nullable', 'string', 'max:500'],
            'reason' => ['required_if:action,cancel', 'string', 'max:500'],
        ]);

        $actorId = $request->user()->id;

        try {
            $order = match ($validated['action']) {
                'confirm_payment' => $this->orderStatus->confirmPayment($order, $actorId),
                'pack' => $this->orderStatus->markPacked($order, $actorId),
                'ship' => $this->orderStatus->markShipped($order, $actorId, $validated['note'] ?? null),
                'out_for_delivery' => $this->orderStatus->markOutForDelivery($order, $actorId),
                'deliver' => $this->orderStatus->markDelivered($order, $actorId),
                'cancel' => $this->orderStatus->cancel($order, $validated['reason'], $actorId),
            };
        } catch (InvalidOrderTransitionException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return (new OrderResource($order))->response();
    }

    /**
     * PATCH /admin/orders/{order}/resolve-return
     * Support staff resolves a return_requested order (FR-19).
     */
    public function resolveReturn(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'resolution' => ['required', 'string', 'in:refund,replace'],
        ]);

        try {
            $order = $this->orderStatus->approveReturn(
                $order,
                $validated['resolution'],
                $request->user()->id,
            );
        } catch (InvalidOrderTransitionException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return (new OrderResource($order))->response();
    }
}
