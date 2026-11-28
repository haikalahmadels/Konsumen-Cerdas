<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminOptionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'risk_indicator_id' => $this->risk_indicator_id,
            'label' => $this->label,
            'risk_value' => (int) $this->risk_value,
            'explanation' => $this->explanation,
            'red_flag_key' => $this->red_flag_key,
            'sort_order' => $this->sort_order,
        ];
    }
}
