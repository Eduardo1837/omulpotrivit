<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ListingResource extends JsonResource
{
    /**
     * Transformă resursa într-un array (Mapper automat Model -> DTO/JSON).
     */
    public function toArray(Request $request): array
    {
        $images = $this->relationLoaded('images')
            ? $this->images->map(fn ($img) => [
                'id' => $img->id,
                'url' => $img->url,
            ])->values()->all()
            : [];

        return [
            'id'             => $this->id,
            'titlu'          => $this->title,
            'descriere'      => $this->description,
            'pret'           => (float) $this->price,
            // Formatare custom (ex: monedă și tip)
            'pret_afisat'    => number_format((float) $this->price, 2) . ' RON',
            'tip_pret'       => ucfirst($this->priceType ?? 'fix'),
            'tip_pret_raw'   => $this->priceType ?? 'fix',
            'oras'           => $this->city ?? 'Nespecificat',
            'category_id'    => $this->category_id,
            // Preluare automată din relația cu categoria (fără lazy-loading dacă nu e încărcată)
            'categorie'      => $this->whenLoaded('category', fn () => $this->category?->name ?? 'Fără categorie', 'Fără categorie'),
            'provider_id'    => $this->provider_id,
            'este_promovat'  => (bool) $this->is_featured,
            'plan_priority_price' => isset($this->plan_priority_price) ? (float) $this->plan_priority_price : null,
            'status'         => ucfirst($this->status ?? 'activ'),
            'views_count'    => (int) ($this->views_count ?? 0),
            'image_url'      => $images[0]['url'] ?? $this->imageUrl,
            'images'         => $images,
        ];
    }
}