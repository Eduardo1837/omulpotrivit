<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReviewResource extends JsonResource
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
            'listing_id' => $this->listing_id,
            'listing_title' => $this->whenLoaded(
                'listing',
                fn () => $this->listing?->title ?? ('Listing #' . $this->listing_id)
            ),
            'author_id' => $this->author_id,
            'author_name' => $this->whenLoaded(
                'author',
                fn () => $this->author?->name ?? 'Utilizator',
                'Utilizator'
            ),
            'rating' => (int) $this->rating,
            'comment' => $this->comment,
            'created_at_human' => $this->created_at?->diffForHumans(),
        ];
    }
}
