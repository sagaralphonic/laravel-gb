<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'status' => $this->status,
            'payment_status' => $this->payment_status,
            'payment_method' => $this->payment_method,
            'subtotal' => $this->subtotal,
            'discount_total' => $this->discount_total,
            'shipping_charge' => $this->shipping_charge,
            'tax_total' => $this->tax_total,
            'grand_total' => $this->grand_total,
            'delivery_slot' => $this->delivery_slot,
            'placed_at' => $this->placed_at?->toIso8601String(),
            'delivered_at' => $this->delivered_at?->toIso8601String(),
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'status_history' => $this->whenLoaded('statusHistory', function () {
                return $this->statusHistory->map(fn ($h) => [
                    'status' => $h->status,
                    'note' => $h->note,
                    'created_at' => $h->created_at->toIso8601String(),
                ]);
            }),
        ];
    }
}
