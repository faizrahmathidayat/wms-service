<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubmitQcRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'products'                  => 'required|array|min:1',
            'products.*.product_id'     => 'required|integer|exists:products,id',
            'products.*.qty_received'   => 'required|integer|min:0',
            'products.*.qty_rejected'   => 'required|integer|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'products.required'            => 'Minimal 1 produk harus disertakan.',
            'products.*.product_id.exists' => 'Produk tidak ditemukan.',
        ];
    }
}
