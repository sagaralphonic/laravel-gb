<?php

namespace App\Http\Controllers\Storefront;

use App\Domain\Catalog\Models\Product;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProductDetailResource;
use App\Http\Resources\ProductListResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /**
     * GET /products (FR-02, FR-03)
     *
     * Supports:
     *  - category (slug)
     *  - plant_type, light_requirement
     *  - pet_safe (boolean)
     *  - min_price, max_price
     *  - search (name / short_description)
     *  - sort: price_asc, price_desc, newest (default)
     */
    public function index(Request $request): JsonResponse
    {
        $query = Product::query()
            ->with(['category', 'primaryImage'])
            ->availableNow(); // active + BR-08 seasonal window check

        if ($request->filled('category')) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $request->string('category')));
        }

        if ($request->filled('plant_type')) {
            $query->where('plant_type', $request->string('plant_type'));
        }

        if ($request->filled('light_requirement')) {
            $query->where('light_requirement', $request->string('light_requirement'));
        }

        if ($request->boolean('pet_safe')) {
            $query->where('is_pet_safe', true);
        }

        if ($request->filled('min_price')) {
            $query->where('base_price', '>=', (float) $request->input('min_price'));
        }

        if ($request->filled('max_price')) {
            $query->where('base_price', '<=', (float) $request->input('max_price'));
        }

        if ($request->filled('search')) {
            $term = '%'.$request->string('search').'%';
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', $term)
                    ->orWhere('short_description', 'like', $term);
            });
        }

        match ($request->string('sort')->value()) {
            'price_asc' => $query->orderBy('base_price', 'asc'),
            'price_desc' => $query->orderBy('base_price', 'desc'),
            default => $query->latest(),
        };

        $products = $query->paginate(20);

        return ProductListResource::collection($products)->response();
    }

    /** GET /products/{slug} (FR-04) */
    public function show(string $slug): JsonResponse
    {
        $product = Product::query()
            ->with(['category', 'variants' => fn ($q) => $q->where('is_active', true), 'images'])
            ->where('slug', $slug)
            ->availableNow()
            ->firstOrFail();

        return (new ProductDetailResource($product))->response();
    }
}
