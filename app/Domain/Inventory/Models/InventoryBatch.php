<?php

namespace App\Domain\Inventory\Models;

use App\Domain\Catalog\Models\ProductVariant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryBatch extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'product_variant_id', 'warehouse_id', 'batch_code',
        'quantity_received', 'quantity_available',
        'received_at', 'expiry_estimate_at', 'health_status',
        'source', 'cost_price',
    ];

    protected $casts = [
        'received_at' => 'datetime',
        'expiry_estimate_at' => 'date',
        'quantity_received' => 'integer',
        'quantity_available' => 'integer',
        'cost_price' => 'decimal:2',
    ];

    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    public function scopeHealthy($query)
    {
        return $query->where('health_status', 'healthy');
    }

    /**
     * BR-02: FIFO — oldest healthy batch first.
     */
    public function scopeFifoOrder($query)
    {
        return $query->orderBy('received_at', 'asc');
    }

    public function hasStock(int $quantity = 1): bool
    {
        return $this->health_status === 'healthy'
            && $this->quantity_available >= $quantity;
    }
}
