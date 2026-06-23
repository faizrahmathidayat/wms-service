<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSortRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'warehouse_id'          => 'required|integer|exists:warehouses,id',
            'sort_date'             => 'required|date|before_or_equal:today',
            'items'                 => 'required|array|min:1',
            'items.*.product_id'    => 'required|integer|exists:products,id|distinct',
            'items.*.qty_retak_halus' => 'required|integer|min:0',
            'items.*.qty_retak_parah' => 'required|integer|min:0',
            'items.*.qty_bolong'    => 'required|integer|min:0',
            'items.*.qty_abnormal'  => 'required|integer|min:0',
            'items.*.qty_mutasi_fg'   => 'required|integer|min:0',
            'items.*.qty_mutasi_toko' => 'required|integer|min:0',
            'items.*.qty_musnah'    => 'required|integer|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'items.required'                   => 'Minimal 1 produk harus disertakan.',
            'items.*.product_id.distinct'      => 'Produk tidak boleh duplikat dalam 1 request.',
            'items.*.product_id.exists'        => 'Produk tidak ditemukan.',
            'sort_date.before_or_equal'        => 'Tanggal sort tidak boleh di masa depan.',
        ];
    }
}
