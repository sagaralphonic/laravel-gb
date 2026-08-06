<?php

namespace App\Http\Controllers\Storefront;

use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Services\ReviewService;
use App\Http\Controllers\Controller;
use App\Http\Resources\ReviewResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class ReviewController extends Controller
{
    public function __construct(
        private readonly ReviewService $reviewService,
    ) {
    }

    /** GET /products/{product}/reviews (FR-11) — public, approved only */
    public function index(Product $product): JsonResponse
    {
        $reviews = $product->reviews()
            ->approved()
            ->with('customer')
            ->latest()
            ->paginate(10);

        return response()->json([
            'average_rating' => $product->averageRating(),
            'review_count' => $product->reviewCount(),
            'reviews' => ReviewResource::collection($reviews),
        ]);
    }

    /** POST /products/{product}/reviews */
    public function store(Request $request, Product $product): JsonResponse
    {
        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title' => ['nullable', 'string', 'max:255'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $review = $this->reviewService->submit(
                customerId: $request->user()->id,
                productId: $product->id,
                rating: $validated['rating'],
                title: $validated['title'] ?? null,
                comment: $validated['comment'] ?? null,
            );
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Thanks for your review! It will be visible once approved.',
            'review' => new ReviewResource($review->load('customer')),
        ], 201);
    }
}
