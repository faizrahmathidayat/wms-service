<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmHandoverRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'qty_received'    => 'required|integer|min:0',
            'qty_bolong'      => 'nullable|integer|min:0',
            'qty_retak_halus' => 'nullable|integer|min:0',
            'qty_retak_parah' => 'nullable|integer|min:0',
            'qty_abnormal'    => 'nullable|integer|min:0',
            'receiver_notes'  => 'nullable|string|max:1000',
            'photos'          => 'required|array|min:1',
            'photos.*'        => 'file|mimes:jpg,jpeg,png|max:5120',
        ];
    }
}
