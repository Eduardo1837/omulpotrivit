<?php

namespace App\Services;

use App\Accessors\CategoryAccessor;
use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;

class CategoryService
{
    public function __construct(
        protected CategoryAccessor $categoryAccessor,
        protected EntityCacheService $entityCache,
        protected EntityLogService $entityLog
    ) {
    }

    /**
     * Returnează toate categoriile (cu listări eager-loaded), din cache.
     */
    public function getAllCategories(): Collection
    {
        return $this->entityCache->remember(
            EntityCacheService::ENTITY_CATEGORIES,
            'all',
            fn () => $this->categoryAccessor->getAll()
        );
    }

    /**
     * Returnează numărul total de categorii, din cache.
     */
    public function countCategories(): int
    {
        return $this->getAllCategories()->count();
    }

    /**
     * Returnează categoriile cu listările active (status = 'activ'), din cache.
     */
    public function getAllCategoriesWithActiveListings(): Collection
    {
        return $this->entityCache->remember(
            EntityCacheService::ENTITY_CATEGORIES,
            'active',
            fn () => $this->categoryAccessor->getAllWithActiveListings()
        );
    }

    /**
     * Găsește o categorie după ID, din cache.
     */
    public function getCategoryById(int|string $id): ?Category
    {
        return $this->entityCache->remember(
            EntityCacheService::ENTITY_CATEGORIES,
            "id.{$id}",
            fn () => $this->categoryAccessor->getById($id)
        );
    }

    /**
     * Creează o categorie nouă și invalidează cache-ul.
     */
    public function createCategory(array $data): Category
    {
        $category = $this->categoryAccessor->create($data);
        $this->invalidateCategoriesCache();

        Log::info('Category created', [
            'category_id' => $category->id,
            'name' => $category->name,
        ]);
        $this->entityLog->info(EntityLogService::ENTITY_CATEGORY, 'created', $category->id, [
            'name' => $category->name,
            'parent_id' => $category->parent_id,
        ]);

        return $category;
    }

    /**
     * Actualizează o categorie și invalidează cache-ul.
     */
    public function updateCategory(int|string $id, array $data): bool
    {
        if (array_key_exists('parent_id', $data) && $data['parent_id'] !== null) {
            $excludedIds = $this->getSelfAndDescendantIds($id);
            if (in_array((int) $data['parent_id'], $excludedIds, true)) {
                Log::warning('Category parent cycle rejected', [
                    'category_id' => $id,
                    'parent_id' => $data['parent_id'],
                ]);
                return false;
            }
        }

        $updated = $this->categoryAccessor->update($id, $data);

        if ($updated) {
            $this->invalidateCategoriesCache();
            Log::info('Category updated', ['category_id' => $id]);
            $this->entityLog->info(EntityLogService::ENTITY_CATEGORY, 'updated', $id, [
                'updated_fields' => array_keys($data),
            ]);
        }

        return $updated;
    }

    /**
     * Returnează categoriile disponibile ca părinte pentru o categorie dată (excluzând categoria curentă și descendenții ei).
     */
    public function getParentCandidatesFor(int|string $excludeId): Collection
    {
        $excludedIds = $this->getSelfAndDescendantIds($excludeId);
        return $this->getAllCategories()->reject(fn ($item) => in_array((int) $item->id, $excludedIds, true));
    }

    /**
     * Returnează ID-ul categoriei și toate ID-urile descendenților săi.
     *
     * @return array<int, int>
     */
    public function getSelfAndDescendantIds(int|string $rootId): array
    {
        $all = $this->getAllCategories();
        $result = [(int) $rootId];
        $queue = [(int) $rootId];

        while (!empty($queue)) {
            $current = array_shift($queue);
            foreach ($all as $category) {
                if ((int) ($category->parent_id ?? 0) === $current && !in_array((int) $category->id, $result, true)) {
                    $result[] = (int) $category->id;
                    $queue[] = (int) $category->id;
                }
            }
        }

        return $result;
    }

    /**
     * Șterge o categorie (doar dacă nu are listări sau cereri asociate) și invalidează cache-ul.
     */
    public function deleteCategory(int|string $id): bool
    {
        $category = $this->categoryAccessor->getById($id);
        if (
            !$category
            || $this->categoryAccessor->hasAnyListings($id)
            || $this->categoryAccessor->hasServiceRequests($id)
        ) {
            return false;
        }

        $deleted = $this->categoryAccessor->delete($id);

        if ($deleted) {
            $this->invalidateCategoriesCache();
            Log::info('Category deleted', ['category_id' => $id]);
            $this->entityLog->info(EntityLogService::ENTITY_CATEGORY, 'deleted', $id);
        }

        return $deleted;
    }

    /**
     * Invalidează cache-ul pentru categorii și entitățile dependente.
     */
    public function invalidateCategoriesCache(array $context = []): void
    {
        $this->entityCache->invalidate(EntityCacheService::ENTITY_CATEGORIES, $context);
    }
}
