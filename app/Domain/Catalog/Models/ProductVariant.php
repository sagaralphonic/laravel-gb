<?php

namespace App\Domain\Catalog\Models;

use App\Domain\Inventory\Models\InventoryBatch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductVariant extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'product_id', 'sku', 'pot_size', 'plant_size',
        'price', 'compare_at_price', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'compare_at_price' => 'decimal:2',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function inventoryBatches(): HasMany
    {
        return $this->hasMany(InventoryBatch::class);
    }

    /**
     * Total sellable quantity across all healthy batches for this variant.
     */
    public function availableStock(): int
    {
        return $this->inventoryBatches()
            ->where('health_status', 'healthy')
            ->sum('quantity_available');
    }

    public function isInStock(): bool
    {
        return $this->availableStock() > 0;
    }
}
