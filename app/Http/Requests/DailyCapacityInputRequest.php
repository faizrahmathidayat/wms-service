<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DailyCapacityInputRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'warehouse_id'    => 'required|integer|exists:warehouses,id',
            'date'            => 'required|date_format:Y-m-d',
            'staff_present'   => 'required|integer|min:0',
            'drivers_present' => 'required|integer|min:0',
        ];
    }
}
