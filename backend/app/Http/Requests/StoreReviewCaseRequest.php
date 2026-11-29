<?php

namespace App\Http\Requests;

use App\Support\RedFlags;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

// POST and PUT /admin/review-cases (API.md §12). Names and products must be fictional (checked by the admin).
class StoreReviewCaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reviewer_name' => ['required', 'string', 'max:50'],
            'product_name' => ['required', 'string', 'max:100'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'review_text' => ['required', 'string', 'max:1000'],
            'posted_label' => ['nullable', 'string', 'max:30'],
            'is_fake' => ['required', 'boolean'],
            'red_flags' => ['nullable', 'array'],
            'red_flags.*' => ['string', 'distinct', Rule::in(RedFlags::tags())],
            'explanation' => ['required', 'string', 'max:2000'],
            'edu_module_id' => ['nullable', 'integer', 'exists:edu_modules,id'],
            'is_active' => ['sometimes', 'required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'rating.between' => 'Rating harus 1 sampai 5.',
            'red_flags.*.in' => 'Red flag tidak dikenal.',
        ];
    }

    // A fake review must teach at least one red flag; a real one has none.
    public function after(): array
    {
        return [function (Validator $v) {
            $flags = $this->input('red_flags') ?? [];
            if ($this->boolean('is_fake') && $flags === []) {
                $v->errors()->add('red_flags', 'Ulasan palsu butuh minimal satu red flag.');
            }
            if (! $this->boolean('is_fake') && $flags !== []) {
                $v->errors()->add('red_flags', 'Ulasan asli tidak memakai red flag.');
            }
        }];
    }
}
