<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreQcCheckRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Cast string boolean dari multipart/form-data ke PHP bool sebelum validasi.
     * Handles is_outside_schedule dan semua products[*].parameters[*].
     */
    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->has('is_outside_schedule')) {
            $merge['is_outside_schedule'] = filter_var($this->input('is_outside_schedule'), FILTER_VALIDATE_BOOLEAN);
        }

        $products = $this->input('products', []);
        foreach ($products as $i => $item) {
            $params = isset($item['parameters']) ? $item['parameters'] : [];
            $casted = [];
            foreach ($params as $key => $value) {
                $casted[$key] = filter_var($value, FILTER_VALIDATE_BOOLEAN);
            }
            $products[$i]['parameters'] = $casted;
        }
        $merge['products'] = $products;

        $this->merge($merge);
    }

    public function rules(): array
    {
        return [
            // Header — untuk receiving session
            'warehouse_id'              => 'required|integer|exists:warehouses,id',
            'supplier_id'               => 'required|integer|exists:suppliers,id',
            'po_number_accurate'        => 'required|string|max:100',
            'is_outside_schedule'       => 'required|boolean',
            'qc_check_notes'            => 'nullable|string|max:2000',

            // Detail — per produk
            'products'                  => 'required|array|min:1',
            'products.*.product_id'     => 'required|integer|exists:products,id',
            'products.*.qty_ordered'    => 'required|integer|min:1',
            'products.*.parameters'     => 'required|array|min:1',
            'products.*.parameters.*'   => 'required|boolean',
            'products.*.notes'          => 'nullable|string|max:1000',
            'products.*.photos'         => 'nullable|array|max:5',
            'products.*.photos.*'       => 'file|mimes:jpg,jpeg,png,webp|max:5120',
        ];
    }

    public function messages(): array
    {
        return [
            'products.required'                => 'Minimal 1 produk harus disertakan.',
            'products.*.parameters.required'   => 'Parameter QC wajib diisi untuk setiap produk.',
            'products.*.parameters.*.boolean'  => 'Setiap parameter harus bernilai true atau false.',
            'products.*.photos.max'            => 'Maksimal 5 foto per produk.',
            'products.*.photos.*.mimes'        => 'Foto harus berformat jpg, jpeg, png, atau webp.',
            'products.*.photos.*.max'          => 'Ukuran foto maksimal 5 MB.',
        ];
    }
}
