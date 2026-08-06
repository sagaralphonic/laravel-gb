<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_name' => $this->productVariant->product->name,
            'sku' => $this->productVariant->sku,
            'pot_size' => $this->productVariant->pot_size,
            'quantity' => $this->quantity,
            'unit_price' => $this->unit_price,
            'total_price' => $this->total_price,
            'is_perishable' => $this->is_perishable,
            'return_eligible_until' => $this->return_eligible_until?->toIso8601String(),
            'is_return_eligible' => $this->isReturnEligible(),
        ];
    }
}
