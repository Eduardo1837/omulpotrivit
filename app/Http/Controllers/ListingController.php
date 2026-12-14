<?php

namespace App\Http\Controllers;

use App\Http\Resources\ListingResource;
use App\Services\CategoryService;
use App\Services\ListingService;
use App\Services\ReviewService;
use App\ViewModels\ListingViewModel;
use Illuminate\Http\Request;

class ListingController extends Controller
{
    public function __construct(
        protected ListingService $listingService,
        protected CategoryService $categoryService,
        protected ReviewService $reviewService
    ) {
    }

    /**
     * Pagina de laborator: afișează categoriile și listările din categoria 1 prin Services.
     */
    public function laborator()
    {
        if (!app()->isLocal() && auth()->user()?->role !== 'admin') {
            abort(403);
        }

        $categoriesEager = $this->categoryService->getAllCategoriesWithActiveListings();
        $categoriesLazy = $this->categoryService->getAllCategories();
        $firstCategoryId = $categoriesLazy->first()?->id ?? 1;
        $listingsFromCategory = $this->listingService->getActiveListingsByCategory($firstCategoryId);

        return view('laborator', compact('categoriesEager', 'categoriesLazy', 'listingsFromCategory'));
    }

    /**
     * Pagina principală: afișează categoriile și cele mai recente/promovate listări active.
     */
    public function home()
    {
        $rawListings = $this->listingService->getHomeListings(6);
        $this->listingService->recordHomeImpressions($rawListings, auth()->id());
        $recentListings = $rawListings->map(fn ($listing) => new ListingViewModel($listing));
        $categories = $this->categoryService->getAllCategoriesWithActiveListings();

        return view('welcome', compact('recentListings', 'categories'));
    }

    // --- ACȚIUNILE INDEX & DETAILS ---
    public function index(Request $request)
    {
        $categoryId = $request->query('category_id');
        $listings = $categoryId !== null && $categoryId !== ''
            ? $this->listingService->getActiveListingsByCategory($categoryId)
            : $this->listingService->getAllActiveListings();

        if ($request->wantsJson()) {
            return ListingResource::collection($listings);
        }

        $viewModels = $listings->map(fn ($l) => new ListingViewModel($l));
        $categories = $this->categoryService->getAllCategories();
        $listingsJson = ListingResource::collection($this->listingService->getAllActiveListings())->resolve();

        return view('listings.index', [
            'listings' => $viewModels,
            'categories' => $categories,
            'listingsJson' => $listingsJson,
        ]);
    }

    public function details(int|string $id)
    {
        $listing = $this->listingService->getActiveListingById($id);
        if (!$listing) {
            if (request()->wantsJson()) {
                return response()->json(['message' => 'Entitatea nu a fost găsită.'], 404);
            }
            abort(404, 'Anunțul nu există.');
        }

        if (request()->wantsJson()) {
            $this->listingService->recordListingClick($listing, auth()->id());
            return new ListingResource($listing);
        }

        $reviews = $this->reviewService->getReviewsForListing($listing->id, visibleOnly: true);

        return view('listings.details', [
            'listing' => new ListingViewModel($listing),
            'reviews' => $reviews,
        ]);
    }

    /**
     * Secțiunea "Anunțurile Mele" pentru utilizatorul autentificat
     */
    public function myListings()
    {
        $isAdminPreview = auth()->user()?->role === 'admin';

        if ($isAdminPreview) {
            $listings = $this->listingService->getAdminPreviewMockupListings();
            $canCreateMore = false;
            $activePlanId = null;
            $quotas = [
                'current_plan' => null,
                'free_listings_limit' => 1,
                'free_listings_used' => 1,
                'free_listings_left' => 0,
                'promotions_limit' => null,
                'promotions_used' => 1,
                'promotions_left' => null,
            ];
        } else {
            $userId = auth()->id();
            $listings = $this->listingService->getUserListings($userId, activeOnly: false);
            $canCreateMore = $this->listingService->canUserCreateListing($userId, false, false);
            $quotas = $this->listingService->getUserQuotas($userId);
            $activePlanId = $quotas['current_plan']?->id;
        }

        $promotionPlans = $this->listingService->getPromotionPlans();

        return view('listings.my-listings', compact('listings', 'canCreateMore', 'promotionPlans', 'isAdminPreview', 'activePlanId', 'quotas'));
    }

    /**
     * Pagina dedicată pentru alegerea și gestionarea planului de promovare al utilizatorului.
     */
    public function plans()
    {
        $isAdminPreview = auth()->user()?->role === 'admin';
        $userId = auth()->id();
        $quotas = $isAdminPreview ? null : $this->listingService->getUserQuotas($userId);
        $activePlanId = $quotas['current_plan']?->id ?? null;
        $promotionPlans = $this->listingService->getPromotionPlans();

        return view('plans.index', compact('promotionPlans', 'activePlanId', 'quotas', 'isAdminPreview'));
    }

    /**
     * Previzualizare mockup pentru pagina de detalii a unui anunț din „Anunțurile Mele” (doar admin).
     */
    public function previewMockupDetails(int|string $id)
    {
        if (auth()->user()?->role !== 'admin') {
            abort(403);
        }

        $listing = $this->listingService->getAdminPreviewMockupListingById($id);
        if (!$listing) {
            abort(404);
        }

        return view('listings.details', [
            'listing' => new ListingViewModel($listing),
            'reviews' => $listing->reviews,
            'userHasReview' => true,
            'isAdminPreview' => true,
        ]);
    }

    /**
     * Previzualizare mockup pentru formularul de editare a unui anunț (doar admin).
     */
    public function previewMockupEdit(int|string $id)
    {
        if (auth()->user()?->role !== 'admin') {
            abort(403);
        }

        $listing = $this->listingService->getAdminPreviewMockupListingById($id);
        if (!$listing) {
            abort(404);
        }

        return view('listings.edit', [
            'listing' => $listing,
            'categories' => $this->categoryService->getAllCategories(),
            'isAdminPreview' => true,
        ]);
    }

    // --- OPERAȚIA CREATE ---

    /**
     * 1. CREATE (GET): Afișează formularul inițial gol
     */
    public function create()
    {
        if (auth()->user()?->role === 'admin') {
            abort(403, 'Administratorii nu pot crea anunțuri.');
        }

        $canCreateFree = $this->listingService->canUserCreateListing(auth()->id(), false, false);
        $categories = $this->categoryService->getAllCategories();

        return view('listings.create', [
            'categories' => $categories,
            'canCreateFree' => $canCreateFree,
        ]);
    }

    /**
     * 2. CREATE (POST): Salvează datele trimise din formular
     */
    public function store(Request $request)
    {
        if (auth()->user()?->role === 'admin') {
            abort(403, 'Administratorii nu pot crea anunțuri.');
        }

        $userId = auth()->id();

        if (!$this->listingService->canUserCreateListing($userId, false)) {
            return redirect()->route('listings.create')
                ->withInput()
                ->with('error', 'Ai atins limita de 1 anunț gratuit. Promovează anunțul existent dintr-un plan activ pentru a elibera slotul gratuit.');
        }

        $validated = $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'required|string',
            'price'       => 'required|numeric|min:0|max:99999999.99',
            'priceType'   => 'required|string|max:50',
            'city'        => 'required|string|max:100',
            'category_id' => 'required|exists:categories,id',
            'images'      => 'nullable|array|max:8',
            'images.*'    => 'image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $validated['is_featured'] = false;
        unset($validated['images']);

        $listing = $this->listingService->createListing($validated, $userId);
        if ($request->hasFile('images')) {
            $this->listingService->uploadListingImages($listing->id, $request->file('images'), $userId, false);
        }

        return redirect()->route('listings.my')->with('success', 'Anunțul a fost creat cu succes!');
    }

    // --- OPERAȚIA EDIT ---

    /**
     * 3. EDIT (GET): Afișează formularul populat cu datele entității existente
     */
    public function edit(int|string $id)
    {
        $listing = $this->listingService->getListingById($id);
        if (!$listing) {
            abort(404, 'Anunțul nu există.');
        }

        if (!$this->listingService->canUserManageListing($listing, auth()->id(), auth()->user()?->role === 'admin')) {
            abort(403, 'Nu ai permisiunea să editezi acest anunț.');
        }

        $categories = $this->categoryService->getAllCategories();

        return view('listings.edit', [
            'listing'    => $listing,
            'categories' => $categories
        ]);
    }

    /**
     * 4. EDIT (POST): Salvează modificările aduse entității
     */
    public function update(Request $request, int|string $id)
    {
        $listing = $this->listingService->getListingById($id);
        if (!$listing) {
            abort(404, 'Anunțul nu există.');
        }

        $isAdmin = auth()->user()?->role === 'admin';
        if (!$this->listingService->canUserManageListing($listing, auth()->id(), $isAdmin)) {
            abort(403, 'Nu ai permisiunea să actualizezi acest anunț.');
        }

        $validated = $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'required|string',
            'price'       => 'required|numeric|min:0|max:99999999.99',
            'priceType'   => 'required|string|max:50',
            'city'        => 'required|string|max:100',
            'category_id' => 'required|exists:categories,id',
            'images'      => 'nullable|array|max:8',
            'images.*'    => 'image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        if ($isAdmin && $request->has('is_featured')) {
            $validated['is_featured'] = $request->boolean('is_featured');
        }
        unset($validated['images']);

        $updated = $this->listingService->updateListing($id, $validated, auth()->id(), $isAdmin);
        if (!$updated) {
            return back()->withInput()->with('error', 'Actualizarea anunțului a eșuat.');
        }

        if ($request->hasFile('images')) {
            $this->listingService->uploadListingImages($id, $request->file('images'), auth()->id(), $isAdmin);
        }

        return redirect()->route('listings.my')->with('success', 'Anunțul a fost actualizat cu succes!');
    }
}
