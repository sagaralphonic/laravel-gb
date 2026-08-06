<?php

namespace App\Http\Controllers\Storefront;

use App\Domain\Order\Exceptions\InvalidOrderTransitionException;
use App\Domain\Order\Models\Order;
use App\Domain\Order\Services\OrderStatusService;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderStatusService $orderStatus,
    ) {
    }

    /** GET /orders — the authenticated customer's own order history. */
    public function index(Request $request): JsonResponse
    {
        $orders = $request->user()
            ->orders()
            ->with('items')
            ->latest('placed_at')
            ->paginate(15);

        return OrderResource::collection($orders)->response();
    }

    /** GET /orders/{order} */
    public function show(Request $request, Order $order): JsonResponse
    {
        $this->authorizeOwnership($request, $order);

        return (new OrderResource($order->load(['items', 'statusHistory'])))
            ->response();
    }

    /**
     * POST /orders/{order}/return
     * Customer-initiated return/replacement request (FR-10).
     */
    public function requestReturn(Request $request, Order $order): JsonResponse
    {
        $this->authorizeOwnership($request, $order);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $order = $this->orderStatus->requestReturn(
                $order,
                $validated['reason'],
                $request->user()->id,
            );
        } catch (InvalidOrderTransitionException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return (new OrderResource($order))->response();
    }

    private function authorizeOwnership(Request $request, Order $order): void
    {
        abort_if($order->customer_id !== $request->user()->id, 403, 'This order does not belong to you.');
    }
}
