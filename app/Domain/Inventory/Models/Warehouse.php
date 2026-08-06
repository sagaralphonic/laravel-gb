<?php

namespace App\Domain\Inventory\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warehouse extends Model
{
    protected $fillable = ['name', 'code', 'address', 'city', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function inventoryBatches(): HasMany
    {
        return $this->hasMany(InventoryBatch::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
