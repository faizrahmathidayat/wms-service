<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class QcParameterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'parameters'                => 'required|array|min:1',
            'parameters.*.parameter_key'=> 'required|string|max:100',
            'parameters.*.label'        => 'required|string|max:200',
            'parameters.*.standard'     => 'nullable|string|max:300',
            'parameters.*.sequence'     => 'required|integer|min:1',
        ];
    }

    public function messages(): array
    {
        return [
            'parameters.required'               => 'Minimal 1 parameter harus disertakan.',
            'parameters.*.parameter_key.required'=> 'parameter_key wajib diisi.',
            'parameters.*.label.required'        => 'Label wajib diisi.',
            'parameters.*.sequence.required'     => 'Urutan (sequence) wajib diisi.',
        ];
    }
}
