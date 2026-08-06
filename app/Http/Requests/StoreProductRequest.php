<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $productId = $this->route('product')?->id;

        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:products,slug,'.$productId],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string'],
            'care_instructions' => ['nullable', 'string'],

            'light_requirement' => ['nullable', 'string', 'in:low,medium,bright_indirect,full_sun'],
            'watering_frequency' => ['nullable', 'string', 'in:low,medium,high'],
            'is_pet_safe' => ['nullable', 'boolean'],
            'climate_zone' => ['nullable', 'string', 'max:100'],
            'plant_type' => ['nullable', 'string', 'max:100'],

            'base_price' => ['required', 'numeric', 'min:0'],

            'is_seasonal' => ['nullable', 'boolean'],
            'season_start' => ['nullable', 'date', 'required_if:is_seasonal,true'],
            'season_end' => ['nullable', 'date', 'after_or_equal:season_start', 'required_if:is_seasonal,true'],

            'is_active' => ['nullable', 'boolean'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],

            // Optional: create variants inline while creating the product
            'variants' => ['sometimes', 'array'],
            'variants.*.sku' => ['required_with:variants', 'string', 'max:100', 'distinct'],
            'variants.*.pot_size' => ['nullable', 'string', 'max:50'],
            'variants.*.plant_size' => ['nullable', 'string', 'max:50'],
            'variants.*.price' => ['required_with:variants', 'numeric', 'min:0'],
            'variants.*.compare_at_price' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('name') && ! $this->filled('slug')) {
            $this->merge(['slug' => Str::slug($this->input('name'))]);
        }
    }
}
