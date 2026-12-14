<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ListingResource;
use App\Http\Resources\PromotionPlanResource;
use App\Http\Resources\ReviewResource;
use App\Services\CategoryService;
use App\Services\ListingService;
use App\Services\ReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ListingController extends Controller
{
    public function __construct(
        protected ListingService $listingService,
        protected CategoryService $categoryService,
        protected ReviewService $reviewService
    ) {
    }

    /**
     * GET /api/home
     * Returnează listările recomandate și categoriile active pentru pagina principală
     */
    public function home(): JsonResponse
    {
        $recentListings = $this->listingService->getHomeListings(6);
        $viewerId = auth()->id() ?? auth('sanctum')->id();
        $this->listingService->recordHomeImpressions($recentListings, $viewerId);

        $categories = $this->categoryService->getAllCategoriesWithActiveListings();

        return response()->json([
            'listings' => ListingResource::collection($recentListings)->resolve(),
            'categories' => CategoryResource::collection($categories)->resolve(),
        ], 200);
    }

    /**
     * GET /api/categories
     * Returnează toate categoriile disponibile în format JSON
     */
    public function categories(): JsonResponse
    {
        return response()->json(
            CategoryResource::collection($this->categoryService->getAllCategories())->resolve(),
            200
        );
    }

    /**
     * GET /api/my-listings
     * Returnează anunțurile utilizatorului autentificat și planurile de promovare
     */
    public function myListings(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;

        $listings = $this->listingService->getUserListings($userId, activeOnly: false);

        return response()->json([
            'listings' => ListingResource::collection($listings)->resolve(),
            'can_create_more' => $this->listingService->canUserCreateListing($userId, false, false),
            'active_plan_id' => $this->listingService->getUserActivePlanId($userId),
            'promotion_plans' => PromotionPlanResource::collection($this->listingService->getPromotionPlans())->resolve(),
            'quotas' => $this->listingService->getUserQuotas($userId),
        ], 200);
    }

    /**
     * GET /api/listings
     * Returnează toate entitățile active în format JSON
     */
    public function index(): JsonResponse
    {
        $listings = $this->listingService->getAllActiveListings();
        return response()->json(ListingResource::collection($listings), 200);
    }

    /**
     * GET /api/listings/{id}
     * Returnează detaliile unei singure entități active și recenziile vizibile
     */
    public function show(Request $request, int|string $id): JsonResponse
    {
        $listing = $this->listingService->getActiveListingById($id);

        if (!$listing) {
            return response()->json(['message' => 'Entitatea nu a fost găsită.'], 404);
        }

        $reviews = $this->reviewService->getReviewsForListing($listing->id, visibleOnly: true);
        $currentUserId = auth()->id() ?? auth('sanctum')->id();
        if ($request->boolean('track', true)) {
            $this->listingService->recordListingClick($listing, $currentUserId);
        }

        $payload = (new ListingResource($listing))->resolve();
        $payload['reviews'] = ReviewResource::collection($reviews)->resolve();
        $payload['user_has_review'] = $currentUserId !== null && $reviews->contains('author_id', $currentUserId);

        return response()->json($payload, 200);
    }

    /**
     * GET /api/listings/{id}/own
     * Returnează detaliile propriei listări (inclusiv inactive) pentru formularul de editare
     */
    public function showOwn(int|string $id): JsonResponse
    {
        $userId = auth()->id();
        if (!$userId) {
            return response()->json(['message' => 'Neautentificat.'], 401);
        }

        $listing = $this->listingService->getListingById($id);
        if (!$listing) {
            return response()->json(['message' => 'Anunțul nu a fost găsit.'], 404);
        }

        if (!$this->listingService->canUserManageListing($listing, $userId, auth()->user()?->role === 'admin')) {
            return response()->json(['message' => 'Nu ai permisiunea să accesezi acest anunț.'], 403);
        }

        return response()->json(new ListingResource($listing), 200);
    }

    /**
     * GET /api/listings/{id}/analytics
     * Returnează statisticile și seria zilnică (7 zile) pentru graficul unui anunț promovat al proprietarului.
     */
    public function analytics(int|string $id): JsonResponse
    {
        $userId = auth()->id();
        if (!$userId) {
            return response()->json(['message' => 'Neautentificat.'], 401);
        }

        $listing = $this->listingService->getListingById($id);
        if (!$listing) {
            return response()->json(['message' => 'Anunțul nu a fost găsit.'], 404);
        }

        if (!$this->listingService->canUserManageListing($listing, $userId, auth()->user()?->role === 'admin')) {
            return response()->json(['message' => 'Nu ai permisiunea să accesezi statisticile acestui anunț.'], 403);
        }

        if (!$listing->is_featured) {
            return response()->json([
                'message' => 'Statisticile detaliate sunt disponibile doar pentru anunțurile promovate.',
            ], 403);
        }

        return response()->json($this->listingService->getListingAnalytics($listing->id, 7), 200);
    }

    /**
     * POST /api/listings
     * Adaugă o entitate nouă primită în Body-ul request-ului (JSON)
     */
    public function store(Request $request): JsonResponse
    {
        $userId = auth()->id();
        if (!$userId) {
            return response()->json(['message' => 'Neautentificat.'], 401);
        }

        if (auth()->user()?->role === 'admin') {
            return response()->json(['message' => 'Administratorii nu pot crea anunțuri.'], 403);
        }

        if (!$this->listingService->canUserCreateListing($userId, false)) {
            return response()->json([
                'message' => 'Ai atins limita de 1 anunț gratuit. Promovează anunțul existent dintr-un plan activ pentru a elibera slotul gratuit.',
            ], 403);
        }

        $validated = $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'required|string',
            'price'       => 'required|numeric|min:0|max:99999999.99',
            'priceType'   => 'nullable|string|max:50',
            'city'        => 'required|string|max:100',
            'category_id' => 'required|exists:categories,id',
            'images'      => 'nullable|array|max:8',
            'images.*'    => 'image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $validated['priceType'] = $validated['priceType'] ?? 'fix';
        $validated['is_featured'] = false;
        unset($validated['images']);

        $listing = $this->listingService->createListing($validated, $userId);

        if ($request->hasFile('images')) {
            $this->listingService->uploadListingImages($listing->id, $request->file('images'), $userId, false);
        }
        $listing = $this->listingService->getListingById($listing->id) ?? $listing;

        return response()->json(new ListingResource($listing), 201);
    }

    /**
     * PUT /api/listings/{id}
     * Actualizează o entitate existentă pe baza datelor din Body (JSON)
     */
    public function update(Request $request, int|string $id): JsonResponse
    {
        $userId = auth()->id();
        if (!$userId) {
            return response()->json(['message' => 'Neautentificat.'], 401);
        }

        $listing = $this->listingService->getListingById($id);

        if (!$listing) {
            return response()->json(['message' => 'Entitatea nu a fost găsită.'], 404);
        }

        $isAdmin = auth()->user()?->role === 'admin';
        if (!$this->listingService->canUserManageListing($listing, $userId, $isAdmin)) {
            return response()->json(['message' => 'Nu ai permisiunea să actualizezi acest anunț.'], 403);
        }

        $validated = $request->validate([
            'title'       => 'sometimes|required|string|max:255',
            'description' => 'sometimes|required|string',
            'price'       => 'sometimes|required|numeric|min:0|max:99999999.99',
            'priceType'   => 'sometimes|required|string|max:50',
            'city'        => 'sometimes|required|string|max:100',
            'category_id' => 'sometimes|required|exists:categories,id',
            'images'      => 'nullable|array|max:8',
            'images.*'    => 'image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        if ($request->hasFile('images')) {
            $existingCount = $listing->relationLoaded('images') ? $listing->images->count() : $listing->images()->count();
            $incomingCount = count($request->file('images'));
            if ($existingCount + $incomingCount > \App\Services\ListingService::MAX_IMAGES_PER_LISTING) {
                return response()->json([
                    'message' => 'Poți avea maximum 8 imagini per anunț.',
                ], 422);
            }
        }

        if ($isAdmin && $request->has('is_featured')) {
            $validated['is_featured'] = $request->boolean('is_featured');
        }
        unset($validated['images']);

        $updated = $this->listingService->updateListing($id, $validated, $userId, $isAdmin);
        if (!$updated) {
            return response()->json(['message' => 'Actualizarea anunțului a eșuat.'], 404);
        }

        if ($request->hasFile('images')) {
            $this->listingService->uploadListingImages($id, $request->file('images'), $userId, $isAdmin);
        }

        $updatedListing = $this->listingService->getListingById($id);
        if (!$updatedListing) {
            return response()->json(['message' => 'Entitatea nu a fost găsită.'], 404);
        }

        return response()->json(new ListingResource($updatedListing), 200);
    }

    /**
     * DELETE /api/listings/{id}/images/{imageId}
     * Șterge o imagine a anunțului deținut de utilizator (sau admin)
     */
    public function destroyImage(int|string $id, int|string $imageId): JsonResponse
    {
        $userId = auth()->id();
        if (!$userId) {
            return response()->json(['message' => 'Neautentificat.'], 401);
        }

        $isAdmin = auth()->user()?->role === 'admin';
        $deleted = $this->listingService->deleteListingImage($id, $imageId, $userId, $isAdmin);

        if (!$deleted) {
            return response()->json(['message' => 'Imaginea nu a fost găsită sau nu ai permisiunea să o ștergi.'], 403);
        }

        return response()->json(['message' => 'Imaginea a fost ștearsă.'], 200);
    }

    /**
     * POST /api/listings/{id}/promote
     * Promovează un anunț al utilizatorului autentificat
     */
    public function promote(Request $request, int|string $id): JsonResponse
    {
        $userId = auth()->id();
        if (!$userId) {
            return response()->json(['message' => 'Neautentificat.'], 401);
        }

        $listing = $this->listingService->getListingById($id);
        if (!$listing) {
            return response()->json(['message' => 'Anunțul nu a fost găsit.'], 404);
        }

        if ((int) $listing->provider_id !== $userId) {
            return response()->json(['message' => 'Nu ai permisiunea să promovezi acest anunț.'], 403);
        }

        $validated = $request->validate([
            'plan_id' => [
                'required',
                'integer',
                Rule::exists('promotion_plans', 'id')
                    ->where('is_deleted', false)
                    ->where('is_hidden', false),
            ],
        ]);

        $limitInfo = $this->listingService->checkPromotionPlanLimit($userId, $id, (int) $validated['plan_id']);
        if ($limitInfo !== null) {
            $message = $limitInfo['max_items'] === 0
                ? "Planul {$limitInfo['plan_name']} nu include anunțuri promovate. Pentru a promova acest anunț, trebuie să faci upgrade la un plan superior."
                : "Ai atins limita de {$limitInfo['max_items']} anunț(uri) promovate pentru planul {$limitInfo['plan_name']}. Pentru a promova mai multe anunțuri, trebuie să faci upgrade la un plan superior.";

            return response()->json([
                'limit_reached' => true,
                'plan_name' => $limitInfo['plan_name'],
                'max_items' => $limitInfo['max_items'],
                'current_count' => $limitInfo['current_count'],
                'message' => $message,
            ], 422);
        }

        $promoted = $this->listingService->promoteListing($id, $userId, (int) $validated['plan_id']);
        if (!$promoted) {
            return response()->json(['message' => 'Anunțul nu poate fi promovat cu planul selectat.'], 422);
        }

        $updatedListing = $this->listingService->getListingById($id);
        if (!$updatedListing) {
            return response()->json(['message' => 'Anunțul nu a fost găsit.'], 404);
        }
        $message = $updatedListing->is_featured
            ? 'Anunțul a fost promovat cu succes.'
            : 'Anunțul a fost trecut pe planul gratuit.';

        return response()->json([
            'message' => $message,
            'listing' => new ListingResource($updatedListing),
            'quotas' => $this->listingService->getUserQuotas($userId),
        ], 200);
    }

    /**
     * PATCH /api/listings/{id}/toggle-status
     * Comută statusul unui anunț între 'activ' și 'inactiv'
     */
    public function toggleStatus(int|string $id): JsonResponse
    {
        $userId = auth()->id();
        if (!$userId) {
            return response()->json(['message' => 'Neautentificat.'], 401);
        }

        $listing = $this->listingService->getListingById($id);
        if (!$listing) {
            return response()->json(['message' => 'Anunțul nu a fost găsit.'], 404);
        }

        $isAdmin = auth()->user()?->role === 'admin';
        if (!$this->listingService->canUserManageListing($listing, $userId, $isAdmin)) {
            return response()->json(['message' => 'Nu ai permisiunea să modifici acest anunț.'], 403);
        }

        $updatedListing = $this->listingService->toggleListingStatus($id, $userId, $isAdmin);
        if (!$updatedListing) {
            return response()->json([
                'message' => 'Nu poți reactiva acest anunț deoarece ai atins limita planului tău activ.',
            ], 422);
        }

        return response()->json([
            'message' => 'Statusul anunțului a fost actualizat.',
            'listing' => new ListingResource($updatedListing),
        ], 200);
    }

    /**
     * DELETE /api/listings/{id}
     * Ștergere logică definitivă (status = 'deleted' cu confirm_delete === 'delete') sau dezactivare (status = 'inactiv')
     */
    public function destroy(Request $request, int|string $id): JsonResponse
    {
        $userId = auth()->id();
        if (!$userId) {
            return response()->json(['message' => 'Neautentificat.'], 401);
        }

        $listing = $this->listingService->getListingById($id);
        if (!$listing || $listing->status === 'deleted') {
            return response()->json(['message' => 'Anunțul nu a fost găsit.'], 404);
        }

        $isAdmin = auth()->user()?->role === 'admin';
        if (!$this->listingService->canUserManageListing($listing, $userId, $isAdmin)) {
            return response()->json(['message' => 'Nu ai permisiunea să ștergi acest anunț.'], 403);
        }

        if ($request->has('confirm_delete')) {
            if (trim((string) $request->input('confirm_delete')) !== 'delete') {
                return response()->json([
                    'message' => 'Tastează "delete" pentru a confirma ștergerea.',
                ], 422);
            }

            $this->listingService->markListingAsDeleted($id, $userId, $isAdmin);

            return response()->json([
                'message' => 'Anunțul a fost șters.',
            ], 200);
        }

        $this->listingService->deleteListing($id, $userId, $isAdmin);

        return response()->json([
            'message' => 'Anunțul a fost dezactivat (ștergere logică).',
        ], 200);
    }
}
