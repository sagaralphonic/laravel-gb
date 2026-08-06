<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductVariantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'pot_size' => $this->pot_size,
            'plant_size' => $this->plant_size,
            'price' => $this->price,
            'compare_at_price' => $this->compare_at_price,
            'in_stock' => $this->isInStock(),
            'available_quantity' => $this->availableStock(),
        ];
    }
}
