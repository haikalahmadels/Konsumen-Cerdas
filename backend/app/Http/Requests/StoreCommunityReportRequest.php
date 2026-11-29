<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// POST /community-reports (API.md §10.1). Status and reviewer fields are never read from input.
class StoreCommunityReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // TrimStrings runs first, so min:30 counts characters after trimming
    public function rules(): array
    {
        return [
            'platform_id' => ['required', 'integer', 'exists:platforms,id'],
            'product_category_id' => ['required', 'integer', 'exists:product_categories,id'],
            'fraud_mode_id' => ['required', 'integer', 'exists:fraud_modes,id'],
            'chronology' => ['required', 'string', 'min:30', 'max:1000'],
            'loss_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'store_name' => ['nullable', 'string', 'max:150'],
        ];
    }

    public function messages(): array
    {
        return [
            'chronology.min' => 'Kronologi minimal 30 karakter.',
            'chronology.max' => 'Kronologi maksimal 1.000 karakter.',
            'loss_amount.min' => 'Perkiraan kerugian tidak boleh negatif.',
            'loss_amount.max' => 'Perkiraan kerugian terlalu besar.',
        ];
    }
}
