<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Admin customer management (FR-21). Route-level middleware should
 * restrict this to customer_support_agent|store_admin|super_admin.
 */
class CustomerController extends Controller
{
    /** GET /admin/customers */
    public function index(Request $request): JsonResponse
    {
        $customers = User::query()
            ->role('customer')
            ->withCount('orders')
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->string('search').'%';
                $q->where(fn ($q2) => $q2->where('name', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->latest()
            ->paginate(20);

        return response()->json($customers);
    }

    /** GET /admin/customers/{customer} */
    public function show(User $customer): JsonResponse
    {
        return response()->json(
            $customer->load(['orders' => fn ($q) => $q->latest()->limit(10), 'addresses', 'supportTickets'])
        );
    }

    /**
     * PATCH /admin/customers/{customer}/toggle-active
     * Block/unblock a customer account (FR-21).
     */
    public function toggleActive(User $customer): JsonResponse
    {
        $customer->update(['is_active' => ! $customer->is_active]);

        return response()->json([
            'message' => $customer->is_active ? 'Customer account activated.' : 'Customer account blocked.',
            'is_active' => $customer->is_active,
        ]);
    }
}
