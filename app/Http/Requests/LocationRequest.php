<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $locationId = $this->route('location');

        return [
            'zone_id'       => 'required|integer|exists:zones,id',
            'code'          => 'required|string|max:100|unique:locations,code,' . ($locationId ?? 'NULL'),
            'capacity_unit' => 'required|integer|min:1',
            'sequence'      => 'nullable|integer|min:1',
            'is_active'     => 'boolean',
        ];
    }
}
