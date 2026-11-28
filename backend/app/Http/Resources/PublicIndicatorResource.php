<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Public questionnaire: never exposes weight, risk_value, explanation or red_flag_key (API.md §5.1).
class PublicIndicatorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'question' => $this->question,
            'description' => $this->description,
            'options' => $this->options->map(fn ($o) => ['id' => $o->id, 'label' => $o->label])->values(),
        ];
    }
}
