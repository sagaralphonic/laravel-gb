<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'short_description' => $this->short_description,
            'description' => $this->description,
            'care_instructions' => $this->care_instructions,
            'light_requirement' => $this->light_requirement,
            'watering_frequency' => $this->watering_frequency,
            'is_pet_safe' => $this->is_pet_safe,
            'climate_zone' => $this->climate_zone,
            'plant_type' => $this->plant_type,
            'base_price' => $this->base_price,
            'is_seasonal' => $this->is_seasonal,
            'in_season' => $this->isInSeason(),
            'average_rating' => $this->averageRating(),
            'review_count' => $this->reviewCount(),
            'category' => new CategoryResource($this->whenLoaded('category')),
            'variants' => ProductVariantResource::collection($this->whenLoaded('variants')),
            'images' => $this->whenLoaded('images', function () {
                return $this->images->map(fn ($img) => [
                    'path' => $img->path,
                    'alt_text' => $img->alt_text,
                    'is_primary' => $img->is_primary,
                ]);
            }),
            'meta' => [
                'title' => $this->meta_title ?? $this->name,
                'description' => $this->meta_description ?? $this->short_description,
            ],
        ];
    }
}
