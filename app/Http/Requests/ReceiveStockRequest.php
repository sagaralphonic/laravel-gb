<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReceiveStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'product_variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'batch_code' => ['required', 'string', 'max:100', 'unique:inventory_batches,batch_code'],
            'quantity_received' => ['required', 'integer', 'min:1'],
            'received_at' => ['nullable', 'date'],
            'expiry_estimate_at' => ['nullable', 'date', 'after:received_at'],
            'health_status' => ['nullable', 'string', 'in:healthy,needs_care,not_sellable'],
            'source' => ['nullable', 'string', 'max:255'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
