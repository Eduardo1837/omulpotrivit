<?php

namespace App\Services;

use App\Accessors\ListingAccessor;
use App\Accessors\ListingImageAccessor;
use App\Accessors\PromotionPlanAccessor;
use App\Events\ListingPromoted;
use App\Models\Listing;
use App\Models\PromotionPlan;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ListingService
{
    public const MAX_IMAGES_PER_LISTING = 8;

    public function __construct(
        protected ListingAccessor $listingAccessor,
        protected PromotionPlanAccessor $promotionPlanAccessor,
        protected ListingImageAccessor $listingImageAccessor,
        protected EntityCacheService $entityCache,
        protected EntityLogService $entityLog,
        protected PromotionPlanService $promotionPlanService,
        protected ListingAnalyticsService $analyticsService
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
        $featured->setRelation('images', collect());
        $featured->setRelation('provider', (object) ['name' => 'Furnizor Demo', 'phone' => '0740 000 001', 'email' => 'demo@omulpotrivit.ro']);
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
        $free->setRelation('images', collect());
        $free->setRelation('provider', (object) ['name' => 'Furnizor Demo', 'phone' => '0740 000 002', 'email' => 'demo@omulpotrivit.ro']);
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
        return $this->promotionPlanService->getPromotionPlans($visibleOnly);
    }

    /**
     * Returnează ID-ul ultimului plan activ al utilizatorului, din cache.
     */
    public function getUserActivePlanId(int|string $userId): ?int
    {
        return $this->promotionPlanService->getUserActivePlanId($userId);
    }

    /**
     * Returnează planul activ curent al utilizatorului (sau planul gratuit implicit), din cache.
     */
    public function getUserCurrentPlan(?int $userId): ?PromotionPlan
    {
        return $this->promotionPlanService->getUserCurrentPlan($userId);
    }

    /**
     * Selectează/activează un plan de promovare pentru utilizator.
     */
    public function selectUserPlan(int $userId, int $planId, string $paymentMethod = 'card'): ?PromotionPlan
    {
        return $this->promotionPlanService->selectUserPlan($userId, $planId, $paymentMethod);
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
        return $this->promotionPlanService->getUserPromotionsHistory($userId);
    }

    /**
     * Verifică dacă utilizatorul poate crea un anunț nou conform regulii planului gratuit:
     * - Un utilizator poate avea maximum 1 anunț gratuit activ (is_featured = false).
     * - Anunțurile promovate (is_featured = true) sunt permise și NU deblochează alte anunțuri gratuite.
     */
    public function canUserCreateListing(?int $userId, bool $isFeatured = false, bool $logOnBlock = true): bool
    {
        if (!$userId) {
            return false;
        }

        if ($isFeatured) {
            return true;
        }

        $activeFreeCount = $this->listingAccessor->countFreeByUserId($userId, activeOnly: true);

        if ($activeFreeCount >= 1) {
            if ($logOnBlock) {
                Log::warning('Listing creation blocked by free-plan quota', [
                    'user_id' => $userId,
                    'active_free_listings_count' => $activeFreeCount,
                ]);
                $this->entityLog->warning(EntityLogService::ENTITY_LISTING, 'quota_blocked', null, [
                    'active_free_listings_count' => $activeFreeCount,
                ], $userId);
            }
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
     * Helper centralizat pentru încărcarea listării și verificarea permisiunii (fail-closed).
     */
    protected function authorizeListingAction(int|string $id, ?int $actingUserId, bool $isAdmin, string $action): ?Listing
    {
        $listing = $this->listingAccessor->getById($id);
        if (!$listing || (!$isAdmin && !$this->canUserManageListing($listing, $actingUserId, false))) {
            Log::warning("Unauthorized or missing listing {$action} attempt", [
                'listing_id' => $id,
                'acting_user_id' => $actingUserId,
            ]);
            $this->entityLog->warning(EntityLogService::ENTITY_LISTING, 'unauthorized_action', $id, [
                'attempted_action' => $action,
            ], $actingUserId);
            return null;
        }

        return $listing;
    }

    /**
     * Actualizează o listare existentă, invalidează cache-ul și înregistrează în log.
     */
    public function updateListing(int|string $id, array $data, ?int $actingUserId = null, bool $isAdmin = false): bool
    {
        $listing = $this->authorizeListingAction($id, $actingUserId, $isAdmin, 'update');
        if (!$listing) {
            return false;
        }

        if (!$isAdmin) {
            $data = Arr::except($data, ['is_featured', 'provider_id', 'status', 'views_count']);
        }

        $wasFeatured = (bool) $listing->is_featured;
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

            if (!$wasFeatured && (($data['is_featured'] ?? false) === true)) {
                Log::info('Listing promoted', [
                    'listing_id' => $id,
                    'acting_user_id' => $actingUserId,
                ]);
                $this->entityLog->info(EntityLogService::ENTITY_LISTING, 'promoted', $id, [
                    'via' => 'update',
                ], $actingUserId);
                $promotedListing = $this->listingAccessor->getById($id) ?? $listing;
                ListingPromoted::dispatch($promotedListing, (int) ($actingUserId ?? $listing->provider_id), null);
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
        if ($planId === null) {
            return null;
        }

        $plan = $this->promotionPlanAccessor->getById($planId);
        if (!$plan || $plan->is_hidden) {
            return [
                'plan_name' => $plan?->name ?? 'Necunoscut',
                'max_items' => 0,
                'current_count' => $this->listingAccessor->countFeaturedByUserId($userId, activeOnly: true),
            ];
        }

        $listing = $this->listingAccessor->getById($listingId);
        if ($listing && $listing->is_featured) {
            if ((float) $plan->price <= 0 && $this->listingAccessor->countFreeByUserId($userId, activeOnly: true) >= 1) {
                return [
                    'plan_name' => $plan->name,
                    'max_items' => 1,
                    'current_count' => 1,
                ];
            }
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
        if ($planId !== null && (!$plan || $plan->is_hidden)) {
            return false;
        }
        $isFeatured = $plan ? ((float) $plan->price > 0) : true;

        $updated = DB::transaction(function () use ($listingId, $userId, $plan, $isFeatured) {
            $ok = $this->listingAccessor->update($listingId, [
                'is_featured' => $isFeatured,
                'status' => 'activ',
            ]);

            if ($ok && $plan) {
                $this->promotionPlanAccessor->recordUserPromotion($userId, $listingId, $plan);
            }

            return $ok;
        });

        if ($updated) {
            if ($plan) {
                $this->invalidatePromotionPlansCache([
                    'action' => 'promote_listing',
                    'user_id' => $userId,
                    'plan_id' => $plan->id,
                ]);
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
        $listing = $this->authorizeListingAction($id, $actingUserId, $isAdmin, 'toggle_status');
        if (!$listing) {
            return null;
        }

        $newStatus = $listing->status === 'activ' ? 'inactiv' : 'activ';

        if (!$isAdmin && $newStatus === 'activ') {
            if (!$listing->is_featured) {
                if (!$this->canUserCreateListing((int) $listing->provider_id, false)) {
                    return null;
                }
            } else {
                $quotas = $this->getUserQuotas((int) $listing->provider_id);
                if ($quotas['promotions_left'] !== null && $quotas['promotions_left'] <= 0) {
                    Log::warning('Listing reactivation blocked by promotion quota', [
                        'listing_id' => $id,
                        'acting_user_id' => $actingUserId,
                    ]);
                    $this->entityLog->warning(EntityLogService::ENTITY_LISTING, 'quota_blocked', $id, [
                        'attempted_action' => 'reactivate_featured',
                    ], $actingUserId);
                    return null;
                }
            }
        }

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

        $listing->status = $newStatus;
        return $listing;
    }

    /**
     * Ștergere logică a unei listări (status = 'inactiv'), invalidare cache și logging.
     */
    public function deleteListing(int|string $id, ?int $actingUserId = null, bool $isAdmin = false): bool
    {
        $listing = $this->authorizeListingAction($id, $actingUserId, $isAdmin, 'soft_delete');
        if (!$listing) {
            return false;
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
        }

        return $deleted;
    }

    /**
     * Marchează o listare ca ștearsă (status = 'deleted') pentru păstrarea istoricului, fără a o elimina din DB.
     */
    public function markListingAsDeleted(int|string $id, ?int $actingUserId = null, bool $isAdmin = false): bool
    {
        $listing = $this->authorizeListingAction($id, $actingUserId, $isAdmin, 'mark_deleted');
        if (!$listing) {
            return false;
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
     * Invalidează cache-ul pentru listări și entitățile dependente.
     */
    public function invalidateListingsCache(array $context = []): void
    {
        $this->entityCache->invalidate(EntityCacheService::ENTITY_LISTINGS, $context);
    }

    /**
     * Încarcă și salvează imagini pentru o listare pe discul public (respectând limita totală de 8 imagini).
     */
    public function uploadListingImages(int|string $listingId, array $uploadedFiles, ?int $actingUserId = null, bool $isAdmin = false): void
    {
        if ($actingUserId !== null && !$isAdmin) {
            $listing = $this->authorizeListingAction($listingId, $actingUserId, false, 'upload_images');
            if (!$listing) {
                return;
            }
        }

        $existingCount = $this->listingImageAccessor->countByListingId($listingId);
        $remainingSlots = max(0, self::MAX_IMAGES_PER_LISTING - $existingCount);
        if ($remainingSlots === 0) {
            return;
        }

        $paths = [];
        foreach (array_slice($uploadedFiles, 0, $remainingSlots) as $file) {
            if ($file && $file->isValid()) {
                $paths[] = $file->store('listings', 'public');
            }
        }

        if ($paths === []) {
            return;
        }

        try {
            $this->listingImageAccessor->createMany($listingId, $paths);
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($paths);
            throw $e;
        }

        $this->invalidateListingsCache();

        Log::info('Listing images uploaded', [
            'listing_id' => $listingId,
            'count' => count($paths),
        ]);
        $this->entityLog->info(EntityLogService::ENTITY_LISTING, 'images_uploaded', $listingId, [
            'count' => count($paths),
        ], $actingUserId);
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

        $path = $image->path;
        $deleted = $this->listingImageAccessor->delete($imageId);

        if ($deleted) {
            Storage::disk('public')->delete($path);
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

    public function getPromotionPlanById(int|string $id): ?PromotionPlan
    {
        return $this->promotionPlanService->getPromotionPlanById($id);
    }

    public function createPromotionPlan(array $data): PromotionPlan
    {
        return $this->promotionPlanService->createPromotionPlan($data);
    }

    public function updatePromotionPlan(int|string $id, array $data): bool
    {
        return $this->promotionPlanService->updatePromotionPlan($id, $data);
    }

    public function togglePromotionPlanVisibility(int|string $id): ?PromotionPlan
    {
        return $this->promotionPlanService->togglePromotionPlanVisibility($id);
    }

    public function deletePromotionPlan(int|string $id): bool
    {
        return $this->promotionPlanService->deletePromotionPlan($id);
    }

    public function invalidatePromotionPlansCache(array $context = []): void
    {
        $this->promotionPlanService->invalidatePromotionPlansCache($context);
    }

    public function recordHomeImpressions(Collection $listings, ?int $viewerId = null): void
    {
        $this->analyticsService->recordHomeImpressions($listings, $viewerId);
    }

    public function recordListingClick(Listing $listing, ?int $viewerId = null): void
    {
        $this->analyticsService->recordListingClick($listing, $viewerId);
    }

    public function getListingAnalytics(int|string $listingId, int $days = 7): array
    {
        return $this->analyticsService->getListingAnalytics($listingId, $days);
    }
}
