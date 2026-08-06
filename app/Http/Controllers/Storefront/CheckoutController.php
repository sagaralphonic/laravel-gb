<?php

namespace App\Http\Controllers\Storefront;

use App\Domain\Inventory\Exceptions\InsufficientStockException;
use App\Domain\Order\DTOs\CartItemData;
use App\Domain\Order\Services\OrderPlacementService;
use App\Http\Controllers\Controller;
use App\Http\Requests\PlaceOrderRequest;
use App\Http\Resources\OrderResource;
use Illuminate\Http\JsonResponse;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly OrderPlacementService $orderPlacement,
    ) {
    }

    /**
     * POST /checkout
     *
     * Places an order from the authenticated customer's cart.
     * Validation (stock existence, address ownership) happens in
     * PlaceOrderRequest; stock AVAILABILITY is checked deeper inside
     * OrderPlacementService, since that must happen inside the same
     * locked transaction as the allocation itself.
     */
    public function store(PlaceOrderRequest $request): JsonResponse
    {
        $cartItems = collect($request->validated('items'))
            ->map(fn (array $item) => CartItemData::fromArray($item));

        try {
            $order = $this->orderPlacement->place(
                customerId: $request->user()->id,
                cartItems: $cartItems,
                shippingAddressId: (int) $request->validated('shipping_address_id'),
                deliverySlot: $request->validated('delivery_slot'),
                paymentMethod: $request->validated('payment_method'),
                // shipping/tax would normally come from a ShippingService /
                // TaxService — left as 0 here pending those modules.
            );
        } catch (InsufficientStockException $e) {
            return response()->json([
                'message' => 'Some items in your cart are no longer available in the requested quantity.',
                'error' => $e->getMessage(),
            ], 409);
        }

        return (new OrderResource($order))
            ->response()
            ->setStatusCode(201);
    }
}
