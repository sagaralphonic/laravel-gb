<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PlaceOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Any authenticated customer may place an order for themselves.
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:20'],

            'shipping_address_id' => [
                'required',
                'integer',
                // Ensures the address actually belongs to the requesting customer.
                function ($attribute, $value, $fail) {
                    $belongsToCustomer = $this->user()
                        ->addresses()
                        ->whereKey($value)
                        ->exists();

                    if (! $belongsToCustomer) {
                        $fail('The selected shipping address is invalid.');
                    }
                },
            ],

            'delivery_slot' => ['nullable', 'string', 'max:100'],
            'payment_method' => ['required', 'string', 'in:cod,card,upi,netbanking,wallet'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Your cart is empty.',
            'items.*.quantity.max' => 'You can order a maximum of 20 units of a single item.',
        ];
    }
}
