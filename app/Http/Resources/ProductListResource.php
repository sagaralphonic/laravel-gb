<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Lightweight shape for listing/search pages — avoids sending full
 * descriptions/care instructions for every card in a grid.
 */
class ProductListResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'short_description' => $this->short_description,
            'plant_type' => $this->plant_type,
            'light_requirement' => $this->light_requirement,
            'is_pet_safe' => $this->is_pet_safe,
            'base_price' => $this->base_price,
            'primary_image' => $this->whenLoaded('primaryImage', fn () => $this->primaryImage?->path),
            'category' => $this->whenLoaded('category', fn () => [
                'id' => $this->category->id,
                'name' => $this->category->name,
                'slug' => $this->category->slug,
            ]),
        ];
    }
}
