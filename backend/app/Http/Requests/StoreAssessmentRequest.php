<?php

namespace App\Http\Requests;

use App\Models\IndicatorOption;
use App\Models\RiskIndicator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreAssessmentRequest extends FormRequest
{
    public const ANSWERS_MESSAGE = 'Jawab semua pertanyaan dengan pilihan yang tersedia.';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'platform_id' => ['required', 'integer', 'exists:platforms,id'],
            'product_category_id' => ['required', 'integer', 'exists:product_categories,id'],
            'store_name' => ['nullable', 'string', 'max:150'],
            'answers' => ['required', 'array'],
            'answers.*.risk_indicator_id' => ['required', 'integer'],
            'answers.*.indicator_option_id' => ['required', 'integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'platform_id.*' => 'Pilih platform tempat toko ini berjualan.',
            'product_category_id.*' => 'Pilih kategori produk.',
            'store_name.max' => 'Nama toko maksimal 150 karakter.',
            'answers.*' => self::ANSWERS_MESSAGE,
        ];
    }

    // Exactly one answer per active indicator, each with a live option that belongs to it.
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $answers = collect($this->input('answers'));
            $activeIds = RiskIndicator::active()->pluck('id')->sort()->values()->all();
            $answeredIds = $answers->pluck('risk_indicator_id')->map(fn ($id) => (int) $id);

            $validOptions = IndicatorOption::whereIn('id', $answers->pluck('indicator_option_id'))->pluck('risk_indicator_id', 'id');
            $optionsMatch = $answers->every(fn ($a) => ($validOptions[(int) $a['indicator_option_id']] ?? null) === (int) $a['risk_indicator_id']);

            if ($answeredIds->duplicates()->isNotEmpty() || $answeredIds->sort()->values()->all() !== $activeIds || ! $optionsMatch) {
                $validator->errors()->add('answers', self::ANSWERS_MESSAGE);
            }
        }];
    }
}
