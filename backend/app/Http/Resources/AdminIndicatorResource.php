<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Admin view: full scoring fields (API.md §12.4).
class AdminIndicatorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'question' => $this->question,
            'description' => $this->description,
            'weight' => (float) $this->weight,
            'sort_order' => $this->sort_order,
            'is_active' => (bool) $this->is_active,
            'edu_module_id' => $this->edu_module_id,
            'options' => AdminOptionResource::collection($this->whenLoaded('options')),
        ];
    }
}
