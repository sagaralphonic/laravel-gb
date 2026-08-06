<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Catalog\Models\Category;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCategoryRequest;
use Illuminate\Http\JsonResponse;

/**
 * Admin catalog management (FR-16, FR-17). Route-level middleware
 * should restrict this to catalog_manager|store_admin|super_admin.
 */
class CategoryController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = Category::query()
            ->with('parent')
            ->withCount('products')
            ->orderBy('sort_order')
            ->paginate(30);

        return response()->json($categories);
    }

    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $category = Category::create($request->validated());

        return response()->json($category, 201);
    }

    public function show(Category $category): JsonResponse
    {
        return response()->json($category->load('parent', 'children'));
    }

    public function update(StoreCategoryRequest $request, Category $category): JsonResponse
    {
        $category->update($request->validated());

        return response()->json($category->fresh());
    }

    /**
     * Soft-deletes (FR-31: no hard deletes). Blocked if the category
     * still has active products, to avoid orphaning them.
     */
    public function destroy(Category $category): JsonResponse
    {
        if ($category->products()->where('is_active', true)->exists()) {
            return response()->json([
                'message' => 'Cannot delete a category that still has active products. Deactivate or reassign them first.',
            ], 422);
        }

        $category->delete();

        return response()->json(['message' => 'Category deleted.']);
    }
}
