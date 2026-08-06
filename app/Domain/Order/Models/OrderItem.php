<?php

namespace App\Domain\Order\Models;

use App\Domain\Catalog\Models\ProductVariant;
use App\Domain\Catalog\Models\Review;
use App\Domain\Inventory\Models\InventoryBatch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Carbon\Carbon;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id', 'product_variant_id', 'inventory_batch_id',
        'quantity', 'unit_price', 'total_price',
        'is_perishable', 'return_eligible_until',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'total_price' => 'decimal:2',
        'is_perishable' => 'boolean',
        'return_eligible_until' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }

    public function inventoryBatch(): BelongsTo
    {
        return $this->belongsTo(InventoryBatch::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    /**
     * BR-03: live plants get a short return window; non-perishables
     * follow the standard window. Called when the item is created.
     */
    public function calculateReturnWindow(Carbon $deliveredAt): Carbon
    {
        return $this->is_perishable
            ? $deliveredAt->copy()->addHours(48)
            : $deliveredAt->copy()->addDays(7);
    }

    public function isReturnEligible(): bool
    {
        return $this->return_eligible_until !== null
            && now()->lessThanOrEqualTo($this->return_eligible_until);
    }
}
