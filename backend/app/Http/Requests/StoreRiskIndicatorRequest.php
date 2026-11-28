<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Used for both POST and PUT /admin/risk-indicators (API.md §12.4).
class StoreRiskIndicatorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:5', Rule::unique('risk_indicators', 'code')->ignore($this->route('risk_indicator'))],
            'question' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'weight' => ['required', 'numeric', 'between:0,1', 'decimal:0,4'],
            'sort_order' => ['nullable', 'integer', 'between:0,255'],
            'is_active' => ['nullable', 'boolean'],
            'edu_module_id' => ['nullable', 'integer', 'exists:edu_modules,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Kode wajib diisi.',
            'code.max' => 'Kode maksimal 5 karakter.',
            'code.unique' => 'Kode ini sudah dipakai indikator lain.',
            'question.required' => 'Pertanyaan wajib diisi.',
            'question.max' => 'Pertanyaan maksimal 255 karakter.',
            'weight.required' => 'Bobot wajib diisi.',
            'weight.between' => 'Bobot harus antara 0 dan 1.',
            'weight.decimal' => 'Bobot maksimal 4 angka di belakang koma.',
            'weight.numeric' => 'Bobot harus berupa angka.',
            'edu_module_id.exists' => 'Modul tidak ditemukan.',
        ];
    }
}
