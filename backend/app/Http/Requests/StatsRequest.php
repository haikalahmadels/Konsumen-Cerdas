<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

// ?from=YYYY-MM-DD&to=YYYY-MM-DD&real_only=true|false (API.md §11.1). Defaults: last 6 months to today.
class StatsRequest extends FormRequest
{
    public const MAX_MONTHS = 24;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'real_only' => ['nullable', 'in:true,false,1,0'],
        ];
    }

    public function messages(): array
    {
        return [
            'from.date_format' => 'Format tanggal awal harus YYYY-MM-DD.',
            'to.date_format' => 'Format tanggal akhir harus YYYY-MM-DD.',
            'to.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            [$from, $to] = $this->range();
            if ($from->gt($to)) { // after_or_equal is skipped when from is absent and defaulted
                $validator->errors()->add('to', 'Tanggal akhir tidak boleh sebelum tanggal awal.');

                return;
            }
            if ($from->copy()->addMonths(self::MAX_MONTHS)->lt($to)) {
                $validator->errors()->add('from', 'Rentang tanggal maksimal 24 bulan.');
            }
        }];
    }

    /** @return array{0: Carbon, 1: Carbon} start of `from` day, end of `to` day, app timezone */
    public function range(): array
    {
        $to = $this->filled('to') ? Carbon::createFromFormat('Y-m-d', $this->input('to'))->endOfDay() : now()->endOfDay();
        $from = $this->filled('from') ? Carbon::createFromFormat('Y-m-d', $this->input('from'))->startOfDay() : $to->copy()->subMonthsNoOverflow(6)->startOfDay();

        return [$from, $to];
    }

    public function realOnly(): bool
    {
        return filter_var($this->input('real_only', false), FILTER_VALIDATE_BOOLEAN);
    }
}
