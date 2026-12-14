<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PromotionPlanResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'price' => (float) $this->price,
            'currency' => $this->currency ?? 'RON',
            'durationDays' => (int) $this->durationDays,
            'maxItems' => $this->maxItems !== null ? (int) $this->maxItems : null,
            'is_hidden' => (bool) $this->is_hidden,
            'is_deleted' => (bool) $this->is_deleted,
        ];
    }
}
