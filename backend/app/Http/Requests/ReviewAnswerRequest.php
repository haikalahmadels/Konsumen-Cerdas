<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReviewAnswerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'position' => ['required', 'integer', 'min:1'],
            'answer_is_fake' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['answer_is_fake.*' => 'Pilih "Asli" atau "Palsu".'];
    }
}
