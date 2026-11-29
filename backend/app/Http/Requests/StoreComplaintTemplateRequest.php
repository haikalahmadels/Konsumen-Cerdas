<?php

namespace App\Http\Requests;

use App\Models\ComplaintTemplate;
use App\Services\ComplaintLetterService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

// POST and PUT /admin/complaint-templates (API.md §12.6).
class StoreComplaintTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'target' => ['required', Rule::in(ComplaintTemplate::TARGETS)],
            'body' => ['required', 'string', 'max:20000'],
            'legal_basis' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['target.in' => 'Tujuan surat harus penjual, platform, atau lembaga.'];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            $body = $this->input('body');
            if (! is_string($body) || $v->errors()->has('body')) {
                return;
            }
            $svc = app(ComplaintLetterService::class);
            if ($bad = $svc->invalidPlaceholders($body)) {
                $names = implode(', ', array_map(fn ($n) => '{{'.$n.'}}', $bad));
                $v->errors()->add('body', "Nama isian tidak valid: {$names}. Pakai huruf kecil dan garis bawah, maksimal 40 karakter.");
            } elseif ($svc->placeholders($body) === []) {
                $v->errors()->add('body', 'Isi surat butuh minimal satu isian, misalnya {{nama_pengirim}}.');
            }
        }];
    }
}
