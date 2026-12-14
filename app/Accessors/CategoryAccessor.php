<?php

namespace App\Accessors;

use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;

class CategoryAccessor
{
    /**
     * Returnează toate categoriile cu părintele și numărul de listări neșterse.
     */
    public function getAll(): Collection
    {
        return Category::with('parent')
            ->withCount(['listings' => fn ($q) => $q->where('status', '!=', 'deleted')])
            ->get();
    }

    /**
     * Returnează toate categoriile împreună cu listările active (status = 'activ').
     */
    public function getAllWithActiveListings(): Collection
    {
        return Category::with(['listings' => fn ($q) => $q->where('status', 'activ')])->get();
    }

    /**
     * Găsește o categorie după ID împreună cu listările neșterse asociate.
     */
    public function getById(int|string $id): ?Category
    {
        return Category::with(['parent', 'listings' => fn ($q) => $q->where('status', '!=', 'deleted')])->find($id);
    }

    /**
     * Adaugă o nouă categorie în baza de date.
     */
    public function create(array $data): Category
    {
        return Category::create($data);
    }

    /**
     * Actualizează datele unei categorii.
     */
    public function update(int|string $id, array $data): bool
    {
        $category = Category::find($id);
        return $category ? $category->update($data) : false;
    }

    public function hasAnyListings(int|string $id): bool
    {
        $category = Category::find($id);
        return $category ? $category->listings()->exists() : false;
    }

    /**
     * Verifică dacă există cereri de servicii asociate categoriei.
     */
    public function hasServiceRequests(int|string $id): bool
    {
        $category = Category::find($id);
        return $category ? $category->hasMany(\App\Models\ServiceRequest::class, 'category_id')->exists() : false;
    }

    /**
     * Șterge o categorie după ID.
     */
    public function delete(int|string $id): bool
    {
        return (bool) Category::destroy($id);
    }
}