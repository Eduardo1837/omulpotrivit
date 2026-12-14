<?php

namespace App\Services;

use App\Accessors\ListingAccessor;
use App\Accessors\ReviewAccessor;
use App\Events\ReviewCreated;
use App\Models\Review;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;

class ReviewService
{
    public function __construct(
        protected ReviewAccessor $reviewAccessor,
        protected ListingAccessor $listingAccessor,
        protected EntityCacheService $entityCache,
        protected EntityLogService $entityLog
    ) {
    }

    /**
     * Returnează recenziile publice vizibile (is_hidden = false) pentru anunțuri active, din cache.
     */
    public function getVisibleReviewsPaginated(int $perPage = 10): LengthAwarePaginator
    {
        $page = Paginator::resolveCurrentPage('page');

        return $this->entityCache->remember(
            EntityCacheService::ENTITY_REVIEWS,
            "visible.paginated.per.{$perPage}.page.{$page}",
            fn () => $this->reviewAccessor->getVisiblePaginated($perPage)
        );
    }

    /**
     * Returnează recenziile unei listări (implicit doar cele vizibile), din cache.
     */
    public function getReviewsForListing(int|string $listingId, bool $visibleOnly = true): Collection
    {
        $scope = $visibleOnly ? 'visible' : 'all';

        return $this->entityCache->remember(
            EntityCacheService::ENTITY_REVIEWS,
            "listing.{$listingId}.{$scope}",
            fn () => $this->reviewAccessor->getByListingId($listingId, $visibleOnly)
        );
    }

    /**
     * Verifică regulile de business pentru crearea unei recenzii (anunț activ, fără auto-recenzie, fără duplicate).
     * Returnează null dacă recenzia este permisă, sau ['status' => int, 'message' => string] în caz de eroare.
     */
    public function checkReviewEligibility(int|string $listingId, int $authorId): ?array
    {
        $listing = $this->listingAccessor->getActiveById($listingId);
        if (!$listing) {
            return [
                'status' => 404,
                'message' => 'Anunțul nu a fost găsit.',
            ];
        }

        if ((int) $listing->provider_id === $authorId) {
            return [
                'status' => 403,
                'message' => 'Nu poți lăsa o recenzie propriului tău anunț.',
            ];
        }

        if ($this->reviewAccessor->existsByListingAndAuthor($listingId, $authorId)) {
            return [
                'status' => 422,
                'message' => 'Ai lăsat deja o recenzie pentru acest anunț.',
            ];
        }

        return null;
    }

    /**
     * Creează o recenzie nouă pentru un autor dat.
     */
    public function createReview(array $data, int $authorId): Review
    {
        $data['author_id'] = $authorId;
        $data['is_hidden'] = false;

        $review = $this->reviewAccessor->create($data);
        $review->loadMissing(['listing', 'author']);
        $this->invalidateReviewsCache([
            'action' => 'create',
            'review_id' => $review->id,
            'listing_id' => $review->listing_id,
        ]);

        Log::info('Review created', [
            'review_id' => $review->id,
            'listing_id' => $review->listing_id,
            'author_id' => $authorId,
        ]);
        $this->entityLog->info(EntityLogService::ENTITY_REVIEW, 'created', $review->id, [
            'listing_id' => $review->listing_id,
            'rating' => $review->rating,
        ], $authorId);

        ReviewCreated::dispatch($review);

        return $review;
    }

    /**
     * Helper pentru verificarea autorului unei recenzii.
     */
    protected function authorizeAuthorReview(int|string $id, int $actingUserId, string $action): ?Review
    {
        $review = $this->reviewAccessor->getById($id);

        if (!$review || (int) $review->author_id !== $actingUserId) {
            Log::warning("Unauthorized or missing review {$action} attempt", [
                'review_id' => $id,
                'acting_user_id' => $actingUserId,
            ]);
            $this->entityLog->warning(EntityLogService::ENTITY_REVIEW, 'unauthorized_action', $id, [
                'attempted_action' => $action,
            ], $actingUserId);
            return null;
        }

        return $review;
    }

    /**
     * Actualizează o recenzie dacă aparține utilizatorului curent și nu este ascunsă de moderator.
     */
    public function updateReview(int|string $id, array $data, int $actingUserId): ?Review
    {
        $review = $this->authorizeAuthorReview($id, $actingUserId, 'update');
        if (!$review || $review->is_hidden) {
            return null;
        }

        $safeData = Arr::only($data, ['rating', 'comment']);
        $this->reviewAccessor->update($id, $safeData);
        $this->invalidateReviewsCache([
            'action' => 'update',
            'review_id' => $id,
            'listing_id' => $review->listing_id,
        ]);

        Log::info('Review updated by author', [
            'review_id' => $id,
            'listing_id' => $review->listing_id,
            'author_id' => $actingUserId,
        ]);
        $this->entityLog->info(EntityLogService::ENTITY_REVIEW, 'updated', $id, [
            'listing_id' => $review->listing_id,
            'updated_fields' => array_keys($safeData),
        ], $actingUserId);

        return $this->reviewAccessor->getById($id);
    }

    /**
     * Șterge recenzia proprie a utilizatorului curent.
     */
    public function deleteOwnReview(int|string $id, int $actingUserId): ?int
    {
        $review = $this->authorizeAuthorReview($id, $actingUserId, 'delete');
        if (!$review) {
            return null;
        }

        $listingId = (int) $review->listing_id;
        $this->reviewAccessor->delete($id);
        $this->invalidateReviewsCache([
            'action' => 'delete',
            'review_id' => $id,
            'listing_id' => $listingId,
        ]);

        Log::info('Review deleted by author', [
            'review_id' => $id,
            'listing_id' => $listingId,
            'author_id' => $actingUserId,
        ]);
        $this->entityLog->info(EntityLogService::ENTITY_REVIEW, 'deleted', $id, [
            'listing_id' => $listingId,
        ], $actingUserId);

        return $listingId;
    }

    /**
     * Comută vizibilitatea (is_hidden) unei recenzii.
     */
    public function toggleVisibility(int|string $id, ?int $actingUserId = null): ?Review
    {
        $review = $this->reviewAccessor->toggleHidden($id);

        if ($review) {
            $this->invalidateReviewsCache([
                'action' => 'toggle_visibility',
                'review_id' => $review->id,
                'is_hidden' => $review->is_hidden,
            ]);

            Log::info('Review visibility toggled', [
                'review_id' => $review->id,
                'is_hidden' => $review->is_hidden,
                'acting_user_id' => $actingUserId,
            ]);
            $this->entityLog->info(EntityLogService::ENTITY_REVIEW, 'visibility_toggled', $review->id, [
                'is_hidden' => (bool) $review->is_hidden,
            ], $actingUserId);
        }

        return $review;
    }

    /**
     * Ștergere logică a unei recenzii (is_hidden = true).
     */
    public function hideReview(int|string $id, ?int $actingUserId = null): bool
    {
        $hidden = $this->reviewAccessor->setHidden($id, true);

        if ($hidden) {
            $this->invalidateReviewsCache([
                'action' => 'hide',
                'review_id' => $id,
            ]);

            Log::info('Review logically hidden (is_hidden = true)', [
                'review_id' => $id,
                'acting_user_id' => $actingUserId,
            ]);
            $this->entityLog->info(EntityLogService::ENTITY_REVIEW, 'hidden', $id, [
                'is_hidden' => true,
            ], $actingUserId);
        } else {
            Log::warning('Review logical hiding failed: review not found', [
                'review_id' => $id,
                'acting_user_id' => $actingUserId,
            ]);
        }

        return $hidden;
    }

    /**
     * Invalidează cache-ul pentru recenzii și entitățile dependente.
     */
    public function invalidateReviewsCache(array $context = []): void
    {
        $this->entityCache->invalidate(EntityCacheService::ENTITY_REVIEWS, $context);
    }
}
