<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\ReviewController;
use App\Http\Middleware\AdminMiddleware;
use Illuminate\Support\Facades\Route;

// ----------------------------------------------------
// Public Routes
// ----------------------------------------------------
Route::get('/', [ListingController::class, 'home'])->name('home');

Route::get('/auth-required', function () {
    return view('auth.auth-required');
})->name('auth.required');

// ----------------------------------------------------
// Authenticated Routes (Requires Login)
// ----------------------------------------------------
Route::middleware(['auth'])->group(function () {
    
    Route::get('/laborator', [ListingController::class, 'laborator'])->name('laborator');

    Route::get('/listings', [ListingController::class, 'index'])->name('listings.index');
    Route::get('/listings/{id}', [ListingController::class, 'details'])->whereNumber('id')->name('listings.details');
    Route::get('/reviews', [ReviewController::class, 'index'])->name('reviews.index');
    
    Route::get('/dashboard', function () {
        if (auth()->user()?->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }
        return redirect()->route('home');
    })->middleware(['verified'])->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/listings/create', [ListingController::class, 'create'])->name('listings.create');
    Route::post('/listings', [ListingController::class, 'store'])->name('listings.store');
    Route::get('/my-listings', [ListingController::class, 'myListings'])->name('listings.my');
    Route::get('/my-plan', [ListingController::class, 'plans'])->name('plans.index');
    Route::get('/my-listings/preview/{id}', [ListingController::class, 'previewMockupDetails'])->whereNumber('id')->name('listings.preview.details');
    Route::get('/my-listings/preview/{id}/edit', [ListingController::class, 'previewMockupEdit'])->whereNumber('id')->name('listings.preview.edit');
    Route::get('/listings/{id}/edit', [ListingController::class, 'edit'])->whereNumber('id')->name('listings.edit');
    Route::post('/listings/{id}/edit', [ListingController::class, 'update'])->whereNumber('id')->name('listings.update');

    Route::get('/reviews/create', [ReviewController::class, 'create'])->name('reviews.create');
    Route::post('/reviews', [ReviewController::class, 'store'])->name('reviews.store');
    Route::put('/reviews/{id}', [ReviewController::class, 'update'])->whereNumber('id')->name('reviews.update');
    Route::delete('/reviews/{id}', [ReviewController::class, 'destroy'])->whereNumber('id')->name('reviews.destroy');

    // ----------------------------------------------------
    // Admin Routes
    // ----------------------------------------------------
   Route::middleware(AdminMiddleware::class)->prefix('admin')->name('admin.')->group(function () {
        // Dashboard
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
        
        // Manage Users
        Route::get('/users', [AdminController::class, 'index'])->name('users.index');
        Route::get('/users/create', [AdminController::class, 'createUser'])->name('users.create');
        Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
        Route::get('/users/{id}/edit', [AdminController::class, 'edit'])->whereNumber('id')->name('users.edit');
        Route::get('/users/{id}/subscriptions', [AdminController::class, 'userSubscriptions'])->whereNumber('id')->name('users.subscriptions');
        Route::put('/users/{id}', [AdminController::class, 'updateUser'])->whereNumber('id')->name('users.update');
        Route::delete('/users/{id}', [AdminController::class, 'destroyUser'])->whereNumber('id')->name('users.destroy');

        // Manage Listings
        Route::get('/listings', [AdminController::class, 'listingsIndex'])->name('listings.index');
        Route::get('/listings/{id}/edit', [AdminController::class, 'editListing'])->whereNumber('id')->name('listings.edit');
        Route::put('/listings/{id}', [AdminController::class, 'updateListing'])->whereNumber('id')->name('listings.update');
        Route::patch('/listings/{id}/toggle-status', [AdminController::class, 'toggleListingStatus'])->whereNumber('id')->name('listings.toggle-status');
        Route::delete('/listings/{id}', [AdminController::class, 'destroyListing'])->whereNumber('id')->name('listings.destroy');

        // Manage Categories
        Route::get('/categories', [AdminController::class, 'categoriesIndex'])->name('categories.index');
        Route::get('/categories/create', [AdminController::class, 'createCategory'])->name('categories.create');
        Route::post('/categories', [AdminController::class, 'storeCategory'])->name('categories.store');
        Route::get('/categories/{id}/edit', [AdminController::class, 'editCategory'])->whereNumber('id')->name('categories.edit');
        Route::put('/categories/{id}', [AdminController::class, 'updateCategory'])->whereNumber('id')->name('categories.update');
        Route::delete('/categories/{id}', [AdminController::class, 'destroyCategory'])->whereNumber('id')->name('categories.destroy');

        // Manage Reviews for a Listing
        Route::get('/listings/{id}/reviews', [AdminController::class, 'listingReviews'])->whereNumber('id')->name('listings.reviews');
        Route::patch('/reviews/{id}/toggle-visibility', [AdminController::class, 'toggleReviewVisibility'])->whereNumber('id')->name('reviews.toggle');
        Route::delete('/reviews/{id}', [AdminController::class, 'destroyReview'])->whereNumber('id')->name('reviews.destroy');

        // Promotion Plans
        Route::get('/plans', [AdminController::class, 'plansIndex'])->name('plans.index');
        Route::get('/plans/create', [AdminController::class, 'createPlan'])->name('plans.create');
        Route::post('/plans', [AdminController::class, 'storePlan'])->name('plans.store');
        Route::get('/plans/{id}/edit', [AdminController::class, 'editPlan'])->whereNumber('id')->name('plans.edit');
        Route::put('/plans/{id}', [AdminController::class, 'updatePlan'])->whereNumber('id')->name('plans.update');
        Route::patch('/plans/{id}/toggle-visibility', [AdminController::class, 'togglePlanVisibility'])->whereNumber('id')->name('plans.toggle');
        Route::delete('/plans/{id}', [AdminController::class, 'destroyPlan'])->whereNumber('id')->name('plans.destroy');
    });
        
});

require __DIR__.'/auth.php';