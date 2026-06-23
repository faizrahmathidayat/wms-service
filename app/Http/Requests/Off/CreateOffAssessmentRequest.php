<?php

namespace App\Http\Requests\Off;

use App\Models\OffAssessment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CreateOffAssessmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $today   = now()->toDateString();
        $maxDate = now()->addDays(7)->toDateString();

        return [
            'warehouse_id'                   => ['required', 'integer', 'exists:warehouses,id'],
            'assessment_date'                => ['required', 'date_format:Y-m-d', "after_or_equal:{$today}", "before_or_equal:{$maxDate}"],
            'staff_present'                  => ['required', 'integer', 'min:1'],
            'drivers_present'                => ['required', 'integer', 'min:0'],
            'so_ids'                         => ['array'],
            'so_ids.*'                       => ['string'],
            'estimasi'                       => ['array'],
            'estimasi.*.items'               => ['required_with:estimasi.*', 'array', 'min:1'],
            'estimasi.*.items.*.product_id'  => ['required', 'integer', 'exists:products,id'],
            'estimasi.*.items.*.qty'         => ['required', 'integer', 'min:1'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            // Block jika ada assessment di warehouse + tanggal yang sama yang masih CALCULATING.
            // CALCULATED/APPROVED/OVERRIDDEN boleh — addendum bisa submit setelah job selesai.
            $calculating = OffAssessment::where('warehouse_id', $this->input('warehouse_id'))
                ->where('assessment_date', $this->input('assessment_date'))
                ->where('status', OffAssessment::STATUS_CALCULATING)
                ->exists();

            if ($calculating) {
                $v->errors()->add(
                    'assessment_date',
                    'Masih ada assessment yang sedang dikalkulasi untuk warehouse dan tanggal ini. Tunggu hingga selesai sebelum submit baru.'
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'assessment_date.after_or_equal'  => 'Tanggal assessment tidak boleh di masa lalu.',
            'assessment_date.before_or_equal' => 'Tanggal assessment maksimal 7 hari ke depan.',
        ];
    }
}
