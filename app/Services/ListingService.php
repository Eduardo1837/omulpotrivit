<?php

namespace App\Services;

use App\Accessors\ListingAccessor;
use App\Accessors\ListingImageAccessor;
use App\Accessors\PromotionPlanAccessor;
use App\Accessors\StatEventAccessor;
use App\Events\ListingPromoted;
use App\Models\Listing;
use App\Models\PromotionPlan;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ListingService
{
    public const CACHE_KEY_HOME_LISTINGS = 'home.listings.active';
    public const CACHE_KEY_ACTIVE_LISTINGS = 'listings.active.all';
    public const CACHE_KEY_PROMOTION_PLANS = 'promotion_plans.all';
    public const CACHE_TTL_SECONDS = 300;

    public function __construct(
        protected ListingAccessor $listingAccessor,
        protected PromotionPlanAccessor $promotionPlanAccessor,
        protected ListingImageAccessor $listingImageAccessor,
        protected StatEventAccessor $statEventAccessor,
        protected EntityCacheService $entityCache,
        protected EntityLogService $entityLog
    ) {
    }

    /**
     * Returnează listările active pentru pagina principală (prioritizând cele promovate), din cache.
     */
    public function getHomeListings(int $limit = 6): Collection
    {
        return $this->entityCache->remember(
            EntityCacheService::ENTITY_LISTINGS,
            "home.{$limit}",
            fn () => $this->listingAccessor->getActiveHomeListings($limit)
        );
    }

    /**
     * Returnează toate listările active, din cache.
     */
    public function getAllActiveListings(): Collection
    {
        return $this->entityCache->remember(
            EntityCacheService::ENTITY_LISTINGS,
            'active.all',
            fn () => $this->listingAccessor->getActiveAll()
        );
    }

    /**
     * Returnează numărul total de listări pentru panoul de administrare, din cache.
     */
    public function countAllListings(): int
    {
        return $this->entityCache->remember(
            EntityCacheService::ENTITY_LISTINGS,
            'count.all',
            fn () => $this->listingAccessor->countAll()
        );
    }

    /**
     * Returnează toate listările (inclusiv inactive) pentru panoul de administrare, din cache.
     */
    public function getAllListingsForAdmin(): Collection
    {
        return $this->entityCache->remember(
            EntityCacheService::ENTITY_LISTINGS,
            'admin.all',
            fn () => $this->listingAccessor->getAll()
        );
    }

    /**
     * Găsește o listare activă după ID (pentru vizualizare publică), din cache.
     */
    public function getActiveListingById(int|string $id): ?Listing
    {
        return $this->entityCache->remember(
            EntityCacheService::ENTITY_LISTINGS,
            "active.id.{$id}",
            fn () => $this->listingAccessor->getActiveById($id)
        );
    }

    /**
     * Găsește o listare după ID indiferent de status (pentru editare de către proprietar/admin), din cache.
     */
    public function getListingById(int|string $id): ?Listing
    {
        return $this->entityCache->remember(
            EntityCacheService::ENTITY_LISTINGS,
            "id.{$id}",
            fn () => $this->listingAccessor->getById($id)
        );
    }

    /**
     * Filtrează listările active după categorie, din cache.
     */
    public function getActiveListingsByCategory(int|string $categoryId): Collection
    {
        return $this->entityCache->remember(
            EntityCacheService::ENTITY_LISTINGS,
            "active.category.{$categoryId}",
            fn () => $this->listingAccessor->getActiveByCategoryId($categoryId)
        );
    }

    /**
     * Returnează listările unui utilizator (cu recenzii vizibile), din cache.
     */
    public function getUserListings(int|string $userId, bool $activeOnly = true): Collection
    {
        $scope = $activeOnly ? 'active' : 'all';

        return $this->entityCache->remember(
            EntityCacheService::ENTITY_LISTINGS,
            "user.{$userId}.{$scope}",
            fn () => $this->listingAccessor->getByUserId($userId, $activeOnly)
        );
    }

    /**
     * Returnează date mockup (nepersisate) pentru previzualizarea secțiunii „Anunțurile Mele” de către admin.
     */
    public function getAdminPreviewMockupListings(): SupportCollection
    {
        $featured = new Listing([
            'category_id' => 1,
            'title' => 'Exemplu Anunț Promovat — Dezvoltare Web & Aplicații',
            'description' => 'Serviciu complet de dezvoltare aplicații web Laravel, API REST și interfețe moderne Tailwind CSS. Exemplu mockup pentru previzualizarea panoului de utilizator.',
            'city' => 'Suceava',
            'price' => 350,
            'priceType' => 'fix',
            'status' => 'activ',
            'is_featured' => true,
            'views_count' => 148,
        ]);
        $featured->id = 1;
        $featured->created_at = now()->subDays(5);
        $featured->setRelation('category', (object) ['id' => 1, 'name' => 'IT & Programare']);
        $featured->setRelation('reviews', collect([
            (object) ['id' => 1, 'author_id' => 0, 'rating' => 5, 'comment' => 'Serviciu excelent, livrare rapidă!', 'created_at' => now()->subDays(2), 'author' => (object) ['name' => 'Client Demo 1']],
            (object) ['id' => 2, 'author_id' => 0, 'rating' => 4, 'comment' => 'Comunicare foarte bună și cod curat.', 'created_at' => now()->subDay(), 'author' => (object) ['name' => 'Client Demo 2']],
        ]));

        $free = new Listing([
            'category_id' => 2,
            'title' => 'Exemplu Anunț Gratuit — Instalații & Reparații',
            'description' => 'Intervenții rapide pentru instalații sanitare și reparații casnice. Exemplu mockup pentru planul gratuit.',
            'city' => 'Iași',
            'price' => 120,
            'priceType' => 'pe ora',
            'status' => 'activ',
            'is_featured' => false,
            'views_count' => 24,
        ]);
        $free->id = 2;
        $free->created_at = now()->subDays(12);
        $free->setRelation('category', (object) ['id' => 2, 'name' => 'Casă & Grădină']);
        $free->setRelation('reviews', collect());

        return collect([$featured, $free]);
    }

    /**
     * Găsește un anunț mockup după ID pentru previzualizarea de către admin.
     */
    public function getAdminPreviewMockupListingById(int|string $id): ?Listing
    {
        return $this->getAdminPreviewMockupListings()
            ->first(fn (Listing $item) => (int) $item->id === (int) $id);
    }

    /**
     * Returnează planurile de promovare disponibile, din cache.
     */
    public function getPromotionPlans(bool $visibleOnly = true): Collection
    {
        $subKey = $visibleOnly ? 'visible.all' : 'all';

        return $this->entityCache->remember(
            EntityCacheService::ENTITY_PROMOTION_PLANS,
            $subKey,
            fn () => $this->promotionPlanAccessor->getAll(visibleOnly: $visibleOnly)
        );
    }

    /**
     * Returnează ID-ul ultimului plan activ al utilizatorului, din cache.
     */
    public function getUserActivePlanId(int|string $userId): ?int
    {
        return $this->entityCache->remember(
            EntityCacheService::ENTITY_PROMOTION_PLANS,
            "user_active_plan_id.{$userId}",
            fn () => $this->promotionPlanAccessor->getLatestActivePlanIdForUser($userId)
        );
    }

    /**
     * Returnează planul activ curent al utilizatorului (sau planul gratuit implicit), din cache.
     */
    public function getUserCurrentPlan(?int $userId): ?PromotionPlan
    {
        if (!$userId) {
            return null;
        }

        return $this->entityCache->remember(
            EntityCacheService::ENTITY_PROMOTION_PLANS,
            "user_current_plan.{$userId}",
            function () use ($userId) {
                $planId = $this->getUserActivePlanId($userId);
                if ($planId) {
                    $plan = $this->getPromotionPlanById($planId);
                    if ($plan) {
                        return $plan;
                    }
                }

                return $this->promotionPlanAccessor->getFreePlan();
            }
        );
    }

    /**
     * Selectează/activează un plan de promovare pentru utilizator.
     */
    public function selectUserPlan(int $userId, int $planId, string $paymentMethod = 'card'): ?PromotionPlan
    {
        $plan = $this->promotionPlanAccessor->getById($planId);
        if (!$plan || $plan->is_hidden || $plan->is_deleted) {
            return null;
        }

        $this->promotionPlanAccessor->setUserPlan($userId, $plan, $paymentMethod);
        $this->invalidatePromotionPlansCache([
            'action' => 'select_user_plan',
            'user_id' => $userId,
            'plan_id' => $plan->id,
        ]);

        Log::info('User selected promotion plan', [
            'user_id' => $userId,
            'plan_id' => $plan->id,
            'plan_name' => $plan->name,
            'payment_method' => $paymentMethod,
        ]);

        $this->entityLog->info(EntityLogService::ENTITY_PROMOTION_PLAN, 'user_selected', $plan->id, [
            'plan_name' => $plan->name,
            'payment_method' => $paymentMethod,
        ], $userId);

        return $plan;
    }

    /**
     * Returnează cotele rămase pentru utilizator: anunțuri gratuite și promovări disponibile.
     */
    public function getUserQuotas(?int $userId): array
    {
        $currentPlan = $this->getUserCurrentPlan($userId);

        if (!$userId) {
            return [
                'current_plan' => null,
                'free_listings_limit' => 1,
                'free_listings_used' => 0,
                'free_listings_left' => 0,
                'promotions_limit' => 0,
                'promotions_used' => 0,
                'promotions_left' => 0,
            ];
        }

        $freeUsed = $this->listingAccessor->countFreeByUserId($userId, activeOnly: true);
        $freeLimit = 1;
        $freeLeft = max(0, $freeLimit - $freeUsed);

        $promotedUsed = $this->listingAccessor->countFeaturedByUserId($userId, activeOnly: true);
        $isPaidPlan = $currentPlan && (float) $currentPlan->price > 0;

        if (!$isPaidPlan) {
            $promotionsLimit = 0;
            $promotionsLeft = 0;
        } elseif ($currentPlan->maxItems === null) {
            $promotionsLimit = null;
            $promotionsLeft = null;
        } else {
            $promotionsLimit = (int) $currentPlan->maxItems;
            $promotionsLeft = max(0, $promotionsLimit - $promotedUsed);
        }

        return [
            'current_plan' => $currentPlan,
            'free_listings_limit' => $freeLimit,
            'free_listings_used' => $freeUsed,
            'free_listings_left' => $freeLeft,
            'promotions_limit' => $promotionsLimit,
            'promotions_used' => $promotedUsed,
            'promotions_left' => $promotionsLeft,
        ];
    }

    /**
     * Returnează istoricul abonamentelor/promovărilor unui utilizator.
     */
    public function getUserPromotionsHistory(int|string $userId): Collection
    {
        return $this->promotionPlanAccessor->getUserPromotionsHistory($userId);
    }

    /**
     * Verifică dacă utilizatorul poate crea un anunț nou conform regulii planului gratuit:
     * - Un utilizator poate avea maximum 1 anunț gratuit activ (is_featured = false).
     * - Anunțurile promovate (is_featured = true) sunt nelimitate și NU deblochează alte anunțuri gratuite.
     */
    public function canUserCreateListing(?int $userId, bool $isFeatured = false): bool
    {
        if (!$userId) {
            return false;
        }

        if ($isFeatured) {
            return true;
        }

        $activeFreeCount = $this->listingAccessor->countFreeByUserId($userId, activeOnly: true);

        if ($activeFreeCount >= 1) {
            Log::warning('Listing creation blocked by free-plan quota', [
                'user_id' => $userId,
                'active_free_listings_count' => $activeFreeCount,
            ]);
            $this->entityLog->warning(EntityLogService::ENTITY_LISTING, 'quota_blocked', null, [
                'active_free_listings_count' => $activeFreeCount,
            ], $userId);
            return false;
        }

        return true;
    }

    /**
     * Creează o listare nouă, invalidează cache-ul și înregistrează în log.
     */
    public function createListing(array $data, int $userId): Listing
    {
        $data['provider_id'] = $userId;
        $data['status'] = $data['status'] ?? 'activ';
        $data['is_featured'] = $data['is_featured'] ?? false;

        $listing = $this->listingAccessor->create($data);
        $this->invalidateListingsCache();

        Log::info('Listing created', [
            'listing_id' => $listing->id,
            'provider_id' => $userId,
            'category_id' => $listing->category_id,
        ]);

        $this->entityLog->info(EntityLogService::ENTITY_LISTING, 'created', $listing->id, [
            'title' => $listing->title,
            'category_id' => $listing->category_id,
            'price' => $listing->price,
            'is_featured' => (bool) $listing->is_featured,
        ], $userId);

        return $listing;
    }

    /**
     * Verifică dacă un utilizator are permisiunea să gestioneze (editeze/șteargă/comute) o listare.
     */
    public function canUserManageListing(Listing $listing, ?int $userId, bool $isAdmin = false): bool
    {
        if ($isAdmin) {
            return true;
        }

        return $userId !== null && (int) $listing->provider_id === $userId;
    }

    /**
     * Actualizează o listare existentă, invalidează cache-ul și înregistrează în log.
     */
    public function updateListing(int|string $id, array $data, ?int $actingUserId = null, bool $isAdmin = false): bool
    {
        if ($actingUserId !== null && !$isAdmin) {
            $listing = $this->listingAccessor->getById($id);
            if (!$listing || !$this->canUserManageListing($listing, $actingUserId, false)) {
                Log::warning('Unauthorized or missing listing update attempt', [
                    'listing_id' => $id,
                    'acting_user_id' => $actingUserId,
                ]);
                $this->entityLog->warning(EntityLogService::ENTITY_LISTING, 'unauthorized_action', $id, [
                    'attempted_action' => 'update',
                ], $actingUserId);
                return false;
            }
        }

        $updated = $this->listingAccessor->update($id, $data);

        if ($updated) {
            $this->invalidateListingsCache();

            Log::info('Listing updated', [
                'listing_id' => $id,
                'acting_user_id' => $actingUserId,
                'updated_fields' => array_keys($data),
            ]);

            $this->entityLog->info(EntityLogService::ENTITY_LISTING, 'updated', $id, [
                'updated_fields' => array_keys($data),
            ], $actingUserId);

            if (($data['is_featured'] ?? false) === true) {
                Log::info('Listing promoted', [
                    'listing_id' => $id,
                    'acting_user_id' => $actingUserId,
                ]);
                $this->entityLog->info(EntityLogService::ENTITY_LISTING, 'promoted', $id, [
                    'via' => 'update',
                ], $actingUserId);
            }
        }

        return $updated;
    }

    /**
     * Verifică dacă utilizatorul a atins limita de anunțuri promovate pentru planul selectat.
     * Returnează detalii despre limită dacă este atinsă, sau null dacă promovarea este permisă.
     */
    public function checkPromotionPlanLimit(int $userId, int|string $listingId, ?int $planId = null): ?array
    {
        if (!$planId) {
            return null;
        }

        $plan = $this->promotionPlanAccessor->getById($planId);
        if (!$plan) {
            return null;
        }

        $listing = $this->listingAccessor->getById($listingId);
        if ($listing && $listing->is_featured) {
            return null;
        }

        if ((float) $plan->price <= 0) {
            Log::warning('Listing promotion blocked: free plan does not allow promoted listings', [
                'listing_id' => $listingId,
                'user_id' => $userId,
                'plan_id' => $plan->id,
            ]);
            $this->entityLog->warning(EntityLogService::ENTITY_LISTING, 'promotion_blocked', $listingId, [
                'reason' => 'free_plan',
                'plan_id' => $plan->id,
            ], $userId);

            return [
                'plan_name' => $plan->name,
                'max_items' => 0,
                'current_count' => $this->listingAccessor->countFeaturedByUserId($userId, activeOnly: true),
            ];
        }

        if ($plan->maxItems === null) {
            return null;
        }

        $currentPromotedCount = $this->listingAccessor->countFeaturedByUserId($userId, activeOnly: true);
        if ($currentPromotedCount >= (int) $plan->maxItems) {
            Log::warning('Listing promotion blocked by plan maxItems limit', [
                'listing_id' => $listingId,
                'user_id' => $userId,
                'plan_id' => $plan->id,
                'max_items' => $plan->maxItems,
                'current_promoted_count' => $currentPromotedCount,
            ]);
            $this->entityLog->warning(EntityLogService::ENTITY_LISTING, 'promotion_blocked', $listingId, [
                'reason' => 'max_items_reached',
                'plan_id' => $plan->id,
                'max_items' => $plan->maxItems,
                'current_promoted_count' => $currentPromotedCount,
            ], $userId);

            return [
                'plan_name' => $plan->name,
                'max_items' => (int) $plan->maxItems,
                'current_count' => $currentPromotedCount,
            ];
        }

        return null;
    }

    /**
     * Promovează o listare a utilizatorului (activează is_featured = true sau false pentru plan gratuit).
     */
    public function promoteListing(int|string $listingId, int $userId, ?int $planId = null): bool
    {
        $listing = $this->listingAccessor->getById($listingId);

        if (!$listing || (int) $listing->provider_id !== $userId) {
            Log::warning('Unauthorized or missing listing promotion attempt', [
                'listing_id' => $listingId,
                'user_id' => $userId,
            ]);
            $this->entityLog->warning(EntityLogService::ENTITY_LISTING, 'unauthorized_action', $listingId, [
                'attempted_action' => 'promote',
            ], $userId);
            return false;
        }

        if ($this->checkPromotionPlanLimit($userId, $listingId, $planId) !== null) {
            return false;
        }

        $plan = $planId ? $this->promotionPlanAccessor->getById($planId) : null;
        $isFeatured = $plan ? ((float) $plan->price > 0) : true;

        $updated = $this->listingAccessor->update($listingId, [
            'is_featured' => $isFeatured,
            'status' => 'activ',
        ]);

        if ($updated) {
            if ($plan) {
                $this->promotionPlanAccessor->recordUserPromotion($userId, $listingId, $plan);
            }
            $this->invalidateListingsCache();
            Log::info($isFeatured ? 'Listing promoted via plan' : 'Listing switched to free plan', [
                'listing_id' => $listingId,
                'user_id' => $userId,
                'plan_id' => $plan?->id,
            ]);
            $this->entityLog->info(
                EntityLogService::ENTITY_LISTING,
                $isFeatured ? 'promoted' : 'switched_to_free',
                $listingId,
                ['plan_id' => $plan?->id, 'plan_name' => $plan?->name],
                $userId
            );

            if ($isFeatured) {
                $promotedListing = $this->listingAccessor->getById($listingId) ?? $listing;
                ListingPromoted::dispatch($promotedListing, $userId, $plan);
            }
        }

        return $updated;
    }

    /**
     * Comută statusul unei listări între 'activ' și 'inactiv' (ștergere/reactivare logică).
     */
    public function toggleListingStatus(int|string $id, ?int $actingUserId = null, bool $isAdmin = false): ?Listing
    {
        $listing = $this->listingAccessor->getById($id);
        if (!$listing) {
            return null;
        }

        if ($actingUserId !== null && !$this->canUserManageListing($listing, $actingUserId, $isAdmin)) {
            Log::warning('Unauthorized listing status toggle attempt', [
                'listing_id' => $id,
                'acting_user_id' => $actingUserId,
            ]);
            $this->entityLog->warning(EntityLogService::ENTITY_LISTING, 'unauthorized_action', $id, [
                'attempted_action' => 'toggle_status',
            ], $actingUserId);
            return null;
        }

        $newStatus = $listing->status === 'activ' ? 'inactiv' : 'activ';
        $this->listingAccessor->update($id, ['status' => $newStatus]);
        $this->invalidateListingsCache();

        Log::info('Listing status toggled', [
            'listing_id' => $id,
            'status' => $newStatus,
            'acting_user_id' => $actingUserId,
        ]);
        $this->entityLog->info(EntityLogService::ENTITY_LISTING, 'status_toggled', $id, [
            'status' => $newStatus,
        ], $actingUserId);

        return $this->listingAccessor->getById($id);
    }

    /**
     * Ștergere logică a unei listări (status = 'inactiv'), invalidare cache și logging.
     */
    public function deleteListing(int|string $id, ?int $actingUserId = null, bool $isAdmin = false): bool
    {
        if ($actingUserId !== null && !$isAdmin) {
            $listing = $this->listingAccessor->getById($id);
            if (!$listing || !$this->canUserManageListing($listing, $actingUserId, false)) {
                Log::warning('Unauthorized or missing listing soft-delete attempt', [
                    'listing_id' => $id,
                    'acting_user_id' => $actingUserId,
                ]);
                $this->entityLog->warning(EntityLogService::ENTITY_LISTING, 'unauthorized_action', $id, [
                    'attempted_action' => 'soft_delete',
                ], $actingUserId);
                return false;
            }
        }

        $deleted = $this->listingAccessor->softDelete($id);

        if ($deleted) {
            $this->invalidateListingsCache();
            Log::info('Listing logically deleted (status set to inactiv)', [
                'listing_id' => $id,
                'acting_user_id' => $actingUserId,
            ]);
            $this->entityLog->info(EntityLogService::ENTITY_LISTING, 'soft_deleted', $id, [
                'status' => 'inactiv',
            ], $actingUserId);
        } else {
            Log::warning('Listing logical deletion failed: listing not found', [
                'listing_id' => $id,
                'acting_user_id' => $actingUserId,
            ]);
        }

        return $deleted;
    }

    /**
     * Marchează o listare ca ștearsă (status = 'deleted') pentru păstrarea istoricului, fără a o elimina din DB.
     */
    public function markListingAsDeleted(int|string $id, ?int $actingUserId = null, bool $isAdmin = false): bool
    {
        if ($actingUserId !== null && !$isAdmin) {
            $listing = $this->listingAccessor->getById($id);
            if (!$listing || !$this->canUserManageListing($listing, $actingUserId, false)) {
                Log::warning('Unauthorized or missing listing delete attempt', [
                    'listing_id' => $id,
                    'acting_user_id' => $actingUserId,
                ]);
                $this->entityLog->warning(EntityLogService::ENTITY_LISTING, 'unauthorized_action', $id, [
                    'attempted_action' => 'mark_deleted',
                ], $actingUserId);
                return false;
            }
        }

        $deleted = $this->listingAccessor->markAsDeleted($id);

        if ($deleted) {
            $this->invalidateListingsCache();
            Log::info('Listing marked as deleted (preserved in DB for history)', [
                'listing_id' => $id,
                'acting_user_id' => $actingUserId,
            ]);
            $this->entityLog->info(EntityLogService::ENTITY_LISTING, 'marked_deleted', $id, [
                'status' => 'deleted',
            ], $actingUserId);
        }

        return $deleted;
    }

    /**
     * Ștergere permanentă (fizică) a unei listări din baza de date.
     */
    public function forceDeleteListing(int|string $id, ?int $actingUserId = null): bool
    {
        $deleted = $this->listingAccessor->delete($id);

        if ($deleted) {
            $this->invalidateListingsCache();
            Log::warning('Listing permanently deleted', [
                'listing_id' => $id,
                'acting_user_id' => $actingUserId,
            ]);
            $this->entityLog->warning(EntityLogService::ENTITY_LISTING, 'force_deleted', $id, [], $actingUserId);
        }

        return $deleted;
    }

    /**
     * Invalidează cache-ul pentru listări și entitățile dependente.
     */
    public function invalidateListingsCache(array $context = []): void
    {
        $this->entityCache->invalidate(EntityCacheService::ENTITY_LISTINGS, $context);
    }

    /**
     * Încarcă și salvează imagini pentru o listare pe discul public.
     */
    public function uploadListingImages(int|string $listingId, array $uploadedFiles): void
    {
        $paths = [];

        foreach ($uploadedFiles as $file) {
            if ($file && $file->isValid()) {
                $paths[] = $file->store('listings', 'public');
            }
        }

        if ($paths === []) {
            return;
        }

        $this->listingImageAccessor->createMany($listingId, $paths);
        $this->invalidateListingsCache();

        Log::info('Listing images uploaded', [
            'listing_id' => $listingId,
            'count' => count($paths),
        ]);
        $this->entityLog->info(EntityLogService::ENTITY_LISTING, 'images_uploaded', $listingId, [
            'count' => count($paths),
        ]);
    }

    /**
     * Șterge o imagine a unei listări (verificând proprietarul sau rolul admin).
     */
    public function deleteListingImage(int|string $listingId, int|string $imageId, int $actingUserId, bool $isAdmin = false): bool
    {
        $image = $this->listingImageAccessor->getById($imageId);
        if (!$image || (int) $image->listing_id !== (int) $listingId) {
            return false;
        }

        if (!$isAdmin && (int) ($image->listing?->provider_id ?? 0) !== $actingUserId) {
            Log::warning('Unauthorized listing image deletion attempt', [
                'listing_id' => $listingId,
                'image_id' => $imageId,
                'acting_user_id' => $actingUserId,
            ]);
            $this->entityLog->warning(EntityLogService::ENTITY_LISTING, 'unauthorized_action', $listingId, [
                'attempted_action' => 'delete_image',
                'image_id' => $imageId,
            ], $actingUserId);
            return false;
        }

        Storage::disk('public')->delete($image->path);
        $deleted = $this->listingImageAccessor->delete($imageId);

        if ($deleted) {
            $this->invalidateListingsCache();
            Log::info('Listing image deleted', [
                'listing_id' => $listingId,
                'image_id' => $imageId,
                'acting_user_id' => $actingUserId,
            ]);
            $this->entityLog->info(EntityLogService::ENTITY_LISTING, 'image_deleted', $listingId, [
                'image_id' => $imageId,
            ], $actingUserId);
        }

        return $deleted;
    }

    /**
     * Găsește un plan de promovare după ID, din cache.
     */
    public function getPromotionPlanById(int|string $id): ?PromotionPlan
    {
        return $this->entityCache->remember(
            EntityCacheService::ENTITY_PROMOTION_PLANS,
            "id.{$id}",
            fn () => $this->promotionPlanAccessor->getById($id)
        );
    }

    /**
     * Creează un plan de promovare nou, invalidează cache-ul și înregistrează în log.
     */
    public function createPromotionPlan(array $data): PromotionPlan
    {
        $plan = $this->promotionPlanAccessor->create($data);
        $this->invalidatePromotionPlansCache();

        Log::info('Promotion plan created', [
            'plan_id' => $plan->id,
            'name' => $plan->name,
            'price' => $plan->price,
        ]);
        $this->entityLog->info(EntityLogService::ENTITY_PROMOTION_PLAN, 'created', $plan->id, [
            'name' => $plan->name,
            'price' => $plan->price,
            'durationDays' => $plan->durationDays,
            'maxItems' => $plan->maxItems,
        ]);

        return $plan;
    }

    /**
     * Actualizează un plan de promovare existent, invalidează cache-ul și înregistrează în log.
     */
    public function updatePromotionPlan(int|string $id, array $data): bool
    {
        $updated = $this->promotionPlanAccessor->update($id, $data);

        if ($updated) {
            $this->invalidatePromotionPlansCache();

            Log::info('Promotion plan updated', [
                'plan_id' => $id,
                'updated_fields' => array_keys($data),
            ]);
            $this->entityLog->info(EntityLogService::ENTITY_PROMOTION_PLAN, 'updated', $id, [
                'updated_fields' => array_keys($data),
            ]);
        }

        return $updated;
    }

    /**
     * Comută vizibilitatea (ascuns/vizibil) unui plan de promovare.
     */
    public function togglePromotionPlanVisibility(int|string $id): ?PromotionPlan
    {
        $plan = $this->promotionPlanAccessor->toggleHidden($id);

        if ($plan) {
            $this->invalidatePromotionPlansCache();

            Log::info('Promotion plan visibility toggled', [
                'plan_id' => $id,
                'is_hidden' => $plan->is_hidden,
            ]);
            $this->entityLog->info(EntityLogService::ENTITY_PROMOTION_PLAN, 'visibility_toggled', $id, [
                'is_hidden' => (bool) $plan->is_hidden,
            ]);
        }

        return $plan;
    }

    /**
     * Șterge logic un plan de promovare (is_deleted = true), păstrând istoricul promovărilor.
     */
    public function deletePromotionPlan(int|string $id): bool
    {
        $deleted = $this->promotionPlanAccessor->delete($id);

        if ($deleted) {
            $this->invalidatePromotionPlansCache();

            Log::info('Promotion plan soft deleted', [
                'plan_id' => $id,
            ]);
            $this->entityLog->info(EntityLogService::ENTITY_PROMOTION_PLAN, 'soft_deleted', $id);
        }

        return $deleted;
    }

    /**
     * Invalidează cache-ul planurilor de promovare și entitățile dependente.
     */
    public function invalidatePromotionPlansCache(array $context = []): void
    {
        $this->entityCache->invalidate(EntityCacheService::ENTITY_PROMOTION_PLANS, $context);
    }

    /**
     * Înregistrează afișările pe pagina principală (home_impression) și poziția (1..N),
     * ignorând propriile anunțuri ale vizitatorului autentificat.
     */
    public function recordHomeImpressions(Collection $listings, ?int $viewerId = null): void
    {
        foreach ($listings->values() as $index => $listing) {
            if ($viewerId !== null && (int) $listing->provider_id === $viewerId) {
                continue;
            }

            $this->statEventAccessor->create([
                'viewer_id' => $viewerId,
                'listing_id' => $listing->id,
                'eventType' => 'home_impression',
                'resultPosition' => $index + 1,
            ]);
        }
    }

    /**
     * Înregistrează un click pe pagina de detalii a anunțului și incrementează views_count,
     * ignorând click-urile proprietarului.
     */
    public function recordListingClick(Listing $listing, ?int $viewerId = null): void
    {
        if ($viewerId !== null && (int) $listing->provider_id === $viewerId) {
            return;
        }

        $this->listingAccessor->incrementViews($listing->id);
        $listing->views_count = ((int) $listing->views_count) + 1;

        $this->statEventAccessor->create([
            'viewer_id' => $viewerId,
            'listing_id' => $listing->id,
            'eventType' => 'click',
        ]);
    }

    /**
     * Returnează datele de analytics (KPI + serie zilnică pe ultimele 7 zile) pentru un anunț promovat.
     */
    public function getListingAnalytics(int|string $listingId, int $days = 7): array
    {
        $listing = $this->listingAccessor->getById($listingId);
        $since = now()->subDays($days - 1)->startOfDay();

        $totalImpressions = $this->statEventAccessor->countByListingAndType($listingId, 'home_impression');
        $totalClicks = $this->statEventAccessor->countByListingAndType($listingId, 'click');
        $effectiveClicks = max($totalClicks, (int) ($listing?->views_count ?? 0));
        $avgPosition = $this->statEventAccessor->getAveragePosition($listingId, 'home_impression');

        $ctr = $totalImpressions > 0
            ? round(($totalClicks / $totalImpressions) * 100, 1)
            : 0.0;

        $events = $this->statEventAccessor->getEventsForListingSince($listingId, $since);

        $dailySeries = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $dateKey = $day->format('Y-m-d');
            $dailySeries[$dateKey] = [
                'date' => $dateKey,
                'label' => $day->format('d M'),
                'home_impressions' => 0,
                'clicks' => 0,
            ];
        }

        foreach ($events as $event) {
            $dateKey = $event->created_at?->format('Y-m-d');
            if (!$dateKey || !isset($dailySeries[$dateKey])) {
                continue;
            }
            if ($event->eventType === 'home_impression') {
                $dailySeries[$dateKey]['home_impressions']++;
            } elseif ($event->eventType === 'click') {
                $dailySeries[$dateKey]['clicks']++;
            }
        }

        $ownerPlan = $listing ? $this->getUserCurrentPlan((int) $listing->provider_id) : null;

        return [
            'listing_id' => (int) $listingId,
            'is_featured' => (bool) ($listing?->is_featured ?? false),
            'plan_name' => $ownerPlan?->name ?? 'Gratuit',
            'plan_price' => (float) ($ownerPlan?->price ?? 0),
            'total_home_impressions' => $totalImpressions,
            'total_clicks' => $effectiveClicks,
            'recorded_clicks' => $totalClicks,
            'ctr_percent' => $ctr,
            'avg_home_position' => $avgPosition,
            'daily_series' => array_values($dailySeries),
        ];
    }
}
