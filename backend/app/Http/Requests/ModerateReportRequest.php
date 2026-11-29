<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// PATCH /admin/community-reports/{id} (API.md §12.7).
class ModerateReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'in:approved,rejected'],
            'admin_note' => ['nullable', 'required_if:status,rejected', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.in' => 'Pilih setujui atau tolak.',
            'admin_note.required_if' => 'Tulis alasan penolakan.',
            'admin_note.max' => 'Catatan maksimal 500 karakter.',
        ];
    }
}
