<?php

namespace App\Http\Requests;

use App\Models\QuestionOption;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SubmitTestRequest extends FormRequest
{
    public const ANSWERS_MESSAGE = 'Jawab semua soal dengan pilihan yang tersedia.';

    public function authorize(): bool
    {
        // Owner only; checked before validation so other users get 403 FORBIDDEN, never a 422 about the attempt.
        return $this->route('testAttempt')?->user_id === $this->user()->id;
    }

    public function rules(): array
    {
        return [
            'answers' => ['required', 'array'],
            'answers.*.question_id' => ['required', 'integer'],
            'answers.*.question_option_id' => ['required', 'integer'],
        ];
    }

    public function messages(): array
    {
        return ['answers.*' => self::ANSWERS_MESSAGE];
    }

    // Exactly the served questions, once each, with an option that belongs to that question.
    public function after(): array
    {
        return [function (Validator $validator) {
            $attempt = $this->route('testAttempt');
            if ($validator->errors()->isNotEmpty() || ! $attempt) {
                return;
            }
            $answers = collect($this->input('answers'));
            $served = collect($attempt->question_order)->pluck('question_id')->sort()->values()->all();
            $sent = $answers->pluck('question_id')->map(fn ($id) => (int) $id);
            $owner = QuestionOption::whereIn('id', $answers->pluck('question_option_id'))->pluck('question_id', 'id');
            $optionsMatch = $answers->every(fn ($a) => ($owner[(int) $a['question_option_id']] ?? null) === (int) $a['question_id']);

            if ($sent->duplicates()->isNotEmpty() || $sent->sort()->values()->all() !== $served || ! $optionsMatch) {
                $validator->errors()->add('answers', self::ANSWERS_MESSAGE);
            }
        }];
    }
}
