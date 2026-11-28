<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// Used for POST /admin/risk-indicators/{id}/options and PUT /admin/indicator-options/{id} (API.md §12.5).
class StoreIndicatorOptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:255'],
            'risk_value' => ['required', 'integer', 'between:0,100'],
            'explanation' => ['nullable', 'string'],
            'red_flag_key' => ['nullable', 'in:personal_account,off_platform'],
            'sort_order' => ['nullable', 'integer', 'between:0,255'],
        ];
    }

    public function messages(): array
    {
        return [
            'label.required' => 'Teks pilihan wajib diisi.',
            'label.max' => 'Teks pilihan maksimal 255 karakter.',
            'risk_value.required' => 'Nilai risiko wajib diisi.',
            'risk_value.*' => 'Nilai risiko harus bilangan bulat 0 sampai 100.',
            'red_flag_key.in' => 'Penanda red flag tidak dikenal.',
        ];
    }
}
