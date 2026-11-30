<?php

namespace App\Http\Requests;

use App\Models\ComplaintTemplate;
use App\Services\ComplaintLetterService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

// POST /complaint-letters/preview|pdf (API.md §9.2–9.3); drafts reuse the same form_data rules.
class ComplaintLetterRequest extends FormRequest
{
    private ?ComplaintTemplate $template = null;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'complaint_template_id' => ['required', 'integer'],
            'form_data' => ['present', 'array'],
            'form_data.*' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return ['form_data.*.string' => 'Isian harus berupa teks.', 'form_data.*.max' => 'Isian maksimal 1.000 karakter.'];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            if ($v->errors()->has('complaint_template_id')) {
                return;
            }
            $tpl = ComplaintTemplate::withTrashed()->find($this->integer('complaint_template_id'));
            if (! $tpl || ! $this->usable($tpl)) {
                $v->errors()->add('complaint_template_id', 'Template surat tidak tersedia.');

                return;
            }
            $form = $this->input('form_data');
            // the letter prints this as Rupiah with thousand separators, so only plain digits are accepted
            $nominal = is_array($form) ? ($form['nominal'] ?? null) : null;
            if (is_string($nominal) && $nominal !== '' && ! preg_match('/^\d{1,15}$/', $nominal)) {
                $v->errors()->add('form_data.nominal', 'Nilai transaksi diisi angka saja, contoh: 350000.');
            }
            if (is_array($form)) {
                $unknown = array_diff(array_map('strval', array_keys($form)), app(ComplaintLetterService::class)->placeholders($tpl->body));
                if ($unknown) {
                    $v->errors()->add('form_data', 'Isian tidak dikenal: '.implode(', ', $unknown).'.');
                }
            }
            $this->template = $tpl;
        }];
    }

    public function template(): ComplaintTemplate
    {
        return $this->template;
    }

    /** @return array<string, string> */
    public function formData(): array
    {
        return array_map(fn ($v) => (string) $v, $this->validated('form_data'));
    }

    // Public use needs an active template; an owner's saved draft keeps its template usable after deactivation.
    private function usable(ComplaintTemplate $tpl): bool
    {
        if ($tpl->is_active && ! $tpl->trashed()) {
            return true;
        }
        $user = $this->user('sanctum');

        return $user && $user->complaintDrafts()->where('complaint_template_id', $tpl->id)->exists();
    }
}
