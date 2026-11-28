<?php

namespace App\Http\Resources;

use App\Services\RiskScoringService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

// API.md §5.2. Never includes store_name (anyone holding the uuid can open it).
class AssessmentResource extends JsonResource
{
    public const DISCLAIMER = 'Hasil ini adalah indikasi risiko, bukan vonis bahwa toko melakukan penipuan.';

    public function toArray(Request $request): array
    {
        $answers = $this->answers->sortBy(fn ($a) => [$a->indicator->sort_order, $a->indicator->id])->values();
        $flagged = $answers->filter(fn ($a) => $a->risk_value_snapshot >= 50)->values();

        return [
            'uuid' => $this->uuid,
            'total_score' => (float) $this->total_score,
            'risk_level' => $this->risk_level,
            'is_overridden' => (bool) $this->is_overridden,
            'message' => RiskScoringService::MESSAGES[$this->risk_level],
            'override_reason' => $this->is_overridden ? $this->overrideReason($answers) : null,
            'disclaimer' => self::DISCLAIMER,
            'platform' => new NamedResource($this->platform),
            'product_category' => new NamedResource($this->productCategory),
            'answers' => $answers->map(fn ($a) => [
                'code' => $a->indicator->code,
                'question' => $a->indicator->question,
                'option' => $a->option->label,
                'weight' => (float) $a->weight_snapshot,
                'risk_value' => (int) $a->risk_value_snapshot,
                'weighted_score' => (float) $a->weighted_score,
            ])->values(),
            'reasons' => $flagged->map(fn ($a) => ['code' => $a->indicator->code, 'explanation' => $a->option->explanation])->values(),
            'recommended_modules' => $flagged->map(fn ($a) => $a->indicator->eduModule)
                ->filter(fn ($m) => $m && $m->is_published)
                ->unique('id')
                ->map(fn ($m) => ['slug' => $m->slug, 'title' => $m->title])
                ->values(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    // Derived from the chosen options' flags, so a reopened result shows the same reason as the first response.
    private function overrideReason(Collection $answers): ?string
    {
        $flags = $answers->map(fn ($a) => $a->option->red_flag_key)->filter()->values();

        return match ($flags->count()) {
            0 => null,
            1 => RiskScoringService::OVERRIDE_REASONS[$flags[0]],
            default => RiskScoringService::OVERRIDE_REASONS['both'],
        };
    }
}
