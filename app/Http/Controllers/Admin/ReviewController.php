<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Catalog\Models\Review;
use App\Domain\Catalog\Services\ReviewService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Review moderation queue (FR-11 admin side). Route-level middleware
 * should restrict this to catalog_manager|store_admin|super_admin.
 */
class ReviewController extends Controller
{
    public function __construct(
        private readonly ReviewService $reviewService,
    ) {
    }

    /** GET /admin/reviews?status=pending|approved */
    public function index(Request $request): JsonResponse
    {
        $reviews = Review::query()
            ->with(['product', 'customer'])
            ->when(
                $request->input('status') === 'pending',
                fn ($q) => $q->where('is_approved', false),
            )
            ->when(
                $request->input('status') === 'approved',
                fn ($q) => $q->where('is_approved', true),
            )
            ->latest()
            ->paginate(20);

        return response()->json($reviews);
    }

    public function approve(Review $review): JsonResponse
    {
        return response()->json($this->reviewService->approve($review));
    }

    public function reject(Request $request, Review $review): JsonResponse
    {
        $validated = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        return response()->json($this->reviewService->reject($review, $validated['reason']));
    }

    public function destroy(Review $review): JsonResponse
    {
        $review->delete(); // soft delete — FR-31

        return response()->json(['message' => 'Review removed.']);
    }
}
