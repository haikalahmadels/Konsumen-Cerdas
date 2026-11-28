<?php

namespace App\Http\Requests;

use App\Models\RiskIndicator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

// PUT /admin/risk-indicators/weights: AHP result for every active indicator (API.md §12.4).
class UpdateWeightsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'weights' => ['required', 'array'],
            'weights.*.id' => ['required', 'integer', 'distinct'],
            'weights.*.weight' => ['required', 'numeric', 'between:0,1', 'decimal:0,4'],
            'consistency_ratio' => ['required', 'numeric', 'min:0', 'lt:0.1'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'weights.required' => 'Isi bobot untuk setiap indikator aktif.',
            'weights.*.weight.*' => 'Bobot harus antara 0 dan 1, maksimal 4 angka di belakang koma.',
            'consistency_ratio.required' => 'Consistency ratio wajib diisi.',
            'consistency_ratio.*' => 'Consistency ratio harus di bawah 0,10.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $sent = collect($this->input('weights'))->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all();
            $active = RiskIndicator::active()->pluck('id')->sort()->values()->all();
            if ($sent !== $active) {
                $validator->errors()->add('weights', 'Isi bobot untuk setiap indikator aktif, tidak lebih dan tidak kurang.');
            }
        }];
    }
}
