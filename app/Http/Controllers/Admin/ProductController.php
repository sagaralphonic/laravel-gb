<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Catalog\Models\Product;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Admin catalog management (FR-16). Route-level middleware should
 * restrict this to catalog_manager|store_admin|super_admin.
 */
class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $products = Product::query()
            ->with('category')
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->integer('category_id')))
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%'.$request->string('search').'%'))
            ->latest()
            ->paginate(20);

        return response()->json($products);
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        $product = DB::transaction(function () use ($request) {
            $product = Product::create($request->safe()->except('variants'));

            foreach ($request->input('variants', []) as $variantData) {
                $product->variants()->create($variantData);
            }

            return $product;
        });

        return response()->json($product->load('variants'), 201);
    }

    public function show(Product $product): JsonResponse
    {
        return response()->json(
            $product->load(['category', 'variants', 'images'])
        );
    }

    public function update(StoreProductRequest $request, Product $product): JsonResponse
    {
        $product->update($request->safe()->except('variants'));

        return response()->json($product->fresh(['category', 'variants']));
    }

    /**
     * Deactivates rather than hard-deletes (FR-31) — a product with
     * order history must remain queryable for past orders/reports.
     */
    public function destroy(Product $product): JsonResponse
    {
        $product->update(['is_active' => false]);
        $product->delete(); // soft delete

        return response()->json(['message' => 'Product deactivated.']);
    }
}
