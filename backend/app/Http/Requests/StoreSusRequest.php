<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return collect(range(1, 10))->mapWithKeys(fn ($i) => ["q{$i}" => ['required', 'integer', 'between:1,5']])->all();
    }

    public function messages(): array
    {
        return ['*.required' => 'Jawab semua pernyataan.', '*.integer' => 'Pilih nilai 1 sampai 5.', '*.between' => 'Pilih nilai 1 sampai 5.'];
    }
}
