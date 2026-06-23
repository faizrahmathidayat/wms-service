<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PutawayRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'batches'                => 'required|array|min:1',
            'batches.*.batch_id'     => 'required|integer|exists:batches,id',
            'batches.*.location_id'  => 'required|integer|exists:locations,id',
        ];
    }
}
