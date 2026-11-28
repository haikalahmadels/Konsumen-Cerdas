<?php

namespace App\Http\Requests;

use App\Models\Question;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

// POST and PUT /admin/questions (API.md §12.6): exactly 4 options A–D, exactly one correct.
class StoreQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'competency' => ['required', Rule::in(Question::COMPETENCIES)],
            'case_content' => ['nullable', 'string'],
            'question_text' => ['required', 'string'],
            'explanation' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'required', 'boolean'],
            'options' => ['required', 'array'],
            'options.*.label' => ['required', 'string'],
            'options.*.option_text' => ['required', 'string'],
            'options.*.is_correct' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'competency.*' => 'Pilih kompetensi soal.',
            'question_text.required' => 'Pertanyaan wajib diisi.',
            'options.required' => 'Soal harus punya tepat 4 pilihan A–D.',
            'options.*.option_text.required' => 'Isi semua teks pilihan.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $options = collect($this->input('options', []));
            if (! $options->every(fn ($o) => is_array($o))) {
                return;
            }
            $labels = $options->pluck('label')->sort()->values()->all();
            if ($labels !== ['A', 'B', 'C', 'D']) {
                $validator->errors()->add('options', 'Soal harus punya tepat 4 pilihan A–D.');
            } elseif ($options->filter(fn ($o) => filter_var($o['is_correct'] ?? false, FILTER_VALIDATE_BOOLEAN))->count() !== 1) {
                $validator->errors()->add('options', 'Tandai tepat satu jawaban benar.');
            }
        }];
    }
}
