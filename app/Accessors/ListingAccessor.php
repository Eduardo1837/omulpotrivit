<?php

namespace App\Accessors;

use App\Models\Listing;
use App\Models\Promotion;
use App\Models\PromotionPlan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ListingAccessor
{
    /**
     * Returnează toate listările (excluzând cele șterse) împreună cu categoria și furnizorul.
     */
    public function getAll(): Collection
    {
        return Listing::with(['category', 'provider'])
            ->where('status', '!=', 'deleted')
            ->latest()
            ->get();
    }

    /**
     * Atașează prețul celui mai scump plan activ al furnizorului (sau al anunțului)
     * și ordonează: 1) is_featured DESC, 2) plan_priority_price DESC, 3) created_at DESC.
     */
    protected function applyPlanPriorityOrder($query)
    {
        $maxPlanPriceSubquery = PromotionPlan::selectRaw('COALESCE(MAX(promotion_plans.price), 0)')
            ->join('promotions', 'promotions.plan_id', '=', 'promotion_plans.id')
            ->where('promotions.status', 'ACTIVE')
            ->where(function ($q) {
                $q->whereColumn('promotions.listing_id', 'listings.id')
                  ->orWhere(function ($q2) {
                      $q2->whereNull('promotions.listing_id')
                         ->whereColumn('promotions.user_id', 'listings.provider_id');
                  });
            })
            ->where(function ($q) {
                $q->whereNull('promotions.endsAt')
                  ->orWhere('promotions.endsAt', '>', now());
            });

        return $query
            ->select('listings.*')
            ->selectSub($maxPlanPriceSubquery, 'plan_priority_price')
            ->orderByDesc('is_featured')
            ->orderByDesc('plan_priority_price')
            ->latest('listings.created_at');
    }

    /**
     * Returnează doar listările active, prioritizând anunțurile promovate.
     */
    public function getActiveAll(): Collection
    {
        $query = Listing::with(['category', 'provider', 'images'])->where('status', 'activ');
        return $this->applyPlanPriorityOrder($query)->get();
    }

    /**
     * Returnează listările active pentru pagina principală, prioritizând anunțurile promovate.
     */
    public function getActiveHomeListings(int $limit = 6): Collection
    {
        $query = Listing::with(['category', 'provider', 'images'])->where('status', 'activ');
        return $this->applyPlanPriorityOrder($query)->take($limit)->get();
    }

    /**
     * Găsește o listare după ID (excluzând cele șterse) împreună cu datele categoriei, ale furnizorului și imaginile.
     */
    public function getById(int|string $id): ?Listing
    {
        return Listing::with(['category', 'provider', 'images'])
            ->where('status', '!=', 'deleted')
            ->find($id);
    }

    /**
     * Găsește o listare activă după ID împreună cu datele categoriei, ale furnizorului și imaginile.
     */
    public function getActiveById(int|string $id): ?Listing
    {
        return Listing::with(['category', 'provider', 'images'])
            ->where('status', 'activ')
            ->find($id);
    }

    /**
     * Filtrează listările (excluzând cele șterse) după cheia străină category_id.
     */
    public function getByCategoryId(int|string $categoryId): Collection
    {
        return Listing::where('category_id', $categoryId)
            ->where('status', '!=', 'deleted')
            ->get();
    }

    /**
     * Filtrează listările active după cheia străină category_id.
     */
    public function getActiveByCategoryId(int|string $categoryId): Collection
    {
        $query = Listing::with(['category', 'provider', 'images'])
            ->where('status', 'activ')
            ->where('category_id', $categoryId);
        return $this->applyPlanPriorityOrder($query)->get();
    }

    /**
     * Returnează listările unui utilizator (cu recenzii vizibile), excluzând cele șterse.
     */
    public function getByUserId(int|string $userId, bool $activeOnly = true): Collection
    {
        $query = Listing::with([
            'category',
            'images',
            'reviews' => fn ($q) => $q->where('is_hidden', false),
        ])
            ->where('provider_id', $userId)
            ->where('status', '!=', 'deleted')
            ->latest();

        if ($activeOnly) {
            $query->where('status', 'activ');
        }

        return $query->get();
    }

    /**
     * Query de bază pentru listările neșterse ale unui utilizator.
     */
    protected function userListingsQuery(int|string $userId, bool $activeOnly = true, ?bool $isFeatured = null): Builder
    {
        $query = Listing::where('provider_id', $userId)
            ->where('status', '!=', 'deleted');

        if ($activeOnly) {
            $query->where('status', 'activ');
        }

        if ($isFeatured !== null) {
            $query->where('is_featured', $isFeatured);
        }

        return $query;
    }

    /**
     * Numără listările unui utilizator (opțional filtrate după is_featured).
     */
    public function countByUserId(int|string $userId, bool $activeOnly = true, ?bool $isFeatured = null): int
    {
        return $this->userListingsQuery($userId, $activeOnly, $isFeatured)->count();
    }

    /**
     * Numără listările gratuite (is_featured = false) ale unui utilizator.
     */
    public function countFreeByUserId(int|string $userId, bool $activeOnly = true): int
    {
        return $this->countByUserId($userId, $activeOnly, false);
    }

    /**
     * Verifică dacă utilizatorul are cel puțin o listare activă promovată.
     */
    public function hasFeaturedByUserId(int|string $userId): bool
    {
        return $this->userListingsQuery($userId, true, true)->exists();
    }

    /**
     * Numără listările promovate (is_featured = true) ale unui utilizator.
     */
    public function countFeaturedByUserId(int|string $userId, bool $activeOnly = true): int
    {
        return $this->countByUserId($userId, $activeOnly, true);
    }

    /**
     * Creează o listare nouă asociată unei categorii.
     */
    public function create(array $data): Listing
    {
        return Listing::create($data);
    }

    /**
     * Actualizează o listare existentă (excluzând cele șterse).
     */
    public function update(int|string $id, array $data): bool
    {
        $listing = Listing::where('status', '!=', 'deleted')->find($id);
        return $listing ? $listing->update($data) : false;
    }

    /**
     * Ștergere logică: marchează listarea ca inactivă (status = 'inactiv').
     */
    public function softDelete(int|string $id): bool
    {
        $listing = Listing::where('status', '!=', 'deleted')->find($id);
        return $listing ? $listing->update(['status' => 'inactiv']) : false;
    }

    /**
     * Marchează listarea ca ștearsă (status = 'deleted') pentru păstrarea istoricului.
     */
    public function markAsDeleted(int|string $id): bool
    {
        $listing = Listing::where('status', '!=', 'deleted')->find($id);
        if (!$listing) {
            return false;
        }

        $updated = $listing->update(['status' => 'deleted', 'is_featured' => false]);
        if ($updated) {
            Promotion::where('listing_id', $id)
                ->where('status', 'ACTIVE')
                ->update(['status' => 'REPLACED', 'endsAt' => now()]);
        }

        return $updated;
    }

    /**
     * Returnează numărul total de listări (excluzând cele șterse).
     */
    public function countAll(): int
    {
        return Listing::where('status', '!=', 'deleted')->count();
    }

    /**
     * Incrementează contorul views_count pentru o listare.
     */
    public function incrementViews(int|string $id): void
    {
        Listing::where('id', $id)->increment('views_count');
    }
}