<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ZoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $zoneId = $this->route('zone');

        return [
            'warehouse_id' => 'required|integer|exists:warehouses,id',
            'code'         => 'required|string|max:50|unique:zones,code,' . ($zoneId ?? 'NULL') . ',id,warehouse_id,' . $this->input('warehouse_id'),
            'name'         => 'required|string|max:200',
            'sequence'     => 'required|integer|min:1',
            'is_active'    => 'boolean',
        ];
    }
}
