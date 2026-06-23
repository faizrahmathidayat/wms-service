<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreHandoverRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'warehouse_id'    => 'required|integer|exists:warehouses,id',
            'from_zone_id'    => 'required|integer|exists:zones,id',
            'to_zone_id'      => 'required|integer|exists:zones,id|different:from_zone_id',
            'batch_id'        => 'required|integer|exists:batches,id',
            'qty_sent'        => 'required|integer|min:1',
            'notes'           => 'nullable|string|max:1000',
            'qty_bolong'      => 'nullable|integer|min:0',
            'qty_retak_halus' => 'nullable|integer|min:0',
            'qty_retak_parah' => 'nullable|integer|min:0',
            'qty_abnormal'    => 'nullable|integer|min:0',
            'photos'          => 'required|array|min:1',
            'photos.*'        => 'file|mimes:jpg,jpeg,png|max:5120',
        ];
    }
}
