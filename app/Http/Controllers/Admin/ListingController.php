<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\CategoryService;
use App\Services\ListingService;
use App\Services\ReviewService;
use App\Services\UserService;
use Illuminate\Http\Request;

class ListingController extends Controller
{
    public function __construct(
        protected ListingService $listingService,
        protected CategoryService $categoryService,
        protected UserService $userService,
        protected ReviewService $reviewService
    ) {
    }

    public function index()
    {
        $listings = $this->listingService->getAllListingsForAdmin();

        return view('admin.listings.index', compact('listings'));
    }

    public function edit(int|string $id)
    {
        $listing = $this->listingService->getListingById($id);
        if (!$listing) {
            abort(404);
        }

        $categories = $this->categoryService->getAllCategories();
        $users = $this->userService->getAllProviders();

        if ($listing->provider && !$users->contains('id', $listing->provider->id)) {
            $users = $users->prepend($listing->provider);
        }

        return view('admin.listings.edit', compact('listing', 'categories', 'users'));
    }

    public function update(Request $request, int|string $id)
    {
        $listing = $this->listingService->getListingById($id);
        if (!$listing) {
            abort(404);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'provider_id' => 'required|exists:users,id',
            'status' => 'required|in:activ,inactiv',
            'is_featured' => 'boolean',
        ]);

        $updated = $this->listingService->updateListing($id, [
            'title' => $validated['title'],
            'category_id' => (int) $validated['category_id'],
            'provider_id' => (int) $validated['provider_id'],
            'status' => $validated['status'],
            'is_featured' => $request->boolean('is_featured'),
        ], auth()->id(), isAdmin: true);

        if (!$updated) {
            return back()->withInput()->with('error', 'Failed to update listing.');
        }

        return redirect()->route('admin.listings.index')->with('success', 'Listing updated successfully.');
    }

    public function toggleStatus(int|string $id)
    {
        $listing = $this->listingService->toggleListingStatus($id, auth()->id(), isAdmin: true);
        if (!$listing) {
            abort(404);
        }

        $label = $listing->status === 'activ' ? 'activated' : 'deactivated';

        return redirect()->route('admin.listings.index')->with('success', "Listing {$label} successfully.");
    }

    public function destroy(Request $request, int|string $id)
    {
        if (trim((string) $request->input('confirm_delete')) !== 'delete') {
            return redirect()->route('admin.listings.index')
                ->with('error', 'Type "delete" to confirm deletion.');
        }

        $deleted = $this->listingService->markListingAsDeleted($id, auth()->id(), isAdmin: true);
        if (!$deleted) {
            abort(404);
        }

        return redirect()->route('admin.listings.index')->with('success', 'Listing soft-deleted successfully.');
    }

    public function reviews(int|string $id)
    {
        $listing = $this->listingService->getListingById($id);
        if (!$listing) {
            abort(404);
        }

        $reviews = $this->reviewService->getReviewsForListing($id, visibleOnly: false);

        return view('admin.listings.reviews', compact('listing', 'reviews'));
    }

    public function toggleReviewVisibility(int|string $id)
    {
        $review = $this->reviewService->toggleVisibility($id, auth()->id());
        if (!$review) {
            abort(404);
        }

        $status = $review->is_hidden ? 'hidden' : 'visible';

        return back()->with('success', "Review is now {$status}.");
    }

    public function destroyReview(int|string $id)
    {
        $hidden = $this->reviewService->hideReview($id, auth()->id());
        if (!$hidden) {
            abort(404);
        }

        return back()->with('success', 'Review hidden successfully.');
    }
}
