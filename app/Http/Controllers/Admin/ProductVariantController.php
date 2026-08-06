<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductVariant;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductVariantRequest;
use Illuminate\Http\JsonResponse;

class ProductVariantController extends Controller
{
    /** POST /admin/products/{product}/variants */
    public function store(StoreProductVariantRequest $request, Product $product): JsonResponse
    {
        $variant = $product->variants()->create($request->validated());

        return response()->json($variant, 201);
    }

    /** PATCH /admin/products/{product}/variants/{variant} */
    public function update(StoreProductVariantRequest $request, Product $product, ProductVariant $variant): JsonResponse
    {
        abort_if($variant->product_id !== $product->id, 404);

        $variant->update($request->validated());

        return response()->json($variant->fresh());
    }

    /** DELETE /admin/products/{product}/variants/{variant} */
    public function destroy(Product $product, ProductVariant $variant): JsonResponse
    {
        abort_if($variant->product_id !== $product->id, 404);

        $variant->update(['is_active' => false]);
        $variant->delete(); // soft delete — FR-31

        return response()->json(['message' => 'Variant deactivated.']);
    }
}
