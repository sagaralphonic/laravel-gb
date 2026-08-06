<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Inventory\Models\InventoryBatch;
use App\Domain\Inventory\Models\InventoryMovement;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReceiveStockRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Admin inventory management (FR-18). Route-level middleware should
 * restrict this to inventory_manager|store_admin|super_admin.
 */
class InventoryBatchController extends Controller
{
    /** GET /admin/inventory-batches */
    public function index(Request $request): JsonResponse
    {
        $batches = InventoryBatch::query()
            ->with(['productVariant.product', 'warehouse'])
            ->when($request->filled('product_variant_id'), fn ($q) => $q->where('product_variant_id', $request->integer('product_variant_id')))
            ->when($request->filled('warehouse_id'), fn ($q) => $q->where('warehouse_id', $request->integer('warehouse_id')))
            ->when($request->filled('health_status'), fn ($q) => $q->where('health_status', $request->string('health_status')))
            ->fifoOrder()
            ->paginate(30);

        return response()->json($batches);
    }

    /**
     * POST /admin/inventory-batches
     * Records newly received stock and logs the movement (BR-07).
     */
    public function store(ReceiveStockRequest $request): JsonResponse
    {
        $batch = DB::transaction(function () use ($request) {
            $batch = InventoryBatch::create([
                ...$request->validated(),
                'quantity_available' => $request->validated('quantity_received'),
                'received_at' => $request->input('received_at', now()),
                'health_status' => $request->input('health_status', 'healthy'),
            ]);

            InventoryMovement::create([
                'inventory_batch_id' => $batch->id,
                'type' => 'stock_in',
                'quantity' => $batch->quantity_received,
                'reason_code' => 'new_stock_received',
                'created_by' => $request->user()?->id,
            ]);

            return $batch;
        });

        return response()->json($batch->load('productVariant.product', 'warehouse'), 201);
    }

    public function show(InventoryBatch $inventoryBatch): JsonResponse
    {
        return response()->json(
            $inventoryBatch->load(['productVariant.product', 'warehouse', 'movements'])
        );
    }

    /**
     * PATCH /admin/inventory-batches/{inventoryBatch}/health
     * Updates health grading — e.g. downgrading a batch to
     * 'needs_care' or 'not_sellable' after a quality inspection.
     * Every change is logged with a mandatory reason code (BR-07).
     */
    public function updateHealth(Request $request, InventoryBatch $inventoryBatch): JsonResponse
    {
        $validated = $request->validate([
            'health_status' => ['required', 'string', 'in:healthy,needs_care,not_sellable'],
            'reason_code' => ['required', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($inventoryBatch, $validated, $request) {
            $inventoryBatch->update(['health_status' => $validated['health_status']]);

            InventoryMovement::create([
                'inventory_batch_id' => $inventoryBatch->id,
                'type' => 'adjustment',
                'quantity' => 0,
                'reason_code' => $validated['reason_code'],
                'note' => $validated['note'] ?? null,
                'created_by' => $request->user()?->id,
            ]);
        });

        return response()->json($inventoryBatch->fresh());
    }
}
