<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OpenLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'zone_id'       => 'required|integer|exists:zones,id',
            'capacity_unit' => 'required|integer|min:1',
        ];
    }
}
