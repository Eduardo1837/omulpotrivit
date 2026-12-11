<?php

use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ListingController as AdminListingController;
use App\Http\Controllers\Admin\PlanController as AdminPlanController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\ProfileController;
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
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

        // Manage Users
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [AdminUserController::class, 'create'])->name('users.create');
        Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
        Route::get('/users/{id}/edit', [AdminUserController::class, 'edit'])->whereNumber('id')->name('users.edit');
        Route::get('/users/{id}/subscriptions', [AdminUserController::class, 'subscriptions'])->whereNumber('id')->name('users.subscriptions');
        Route::put('/users/{id}', [AdminUserController::class, 'update'])->whereNumber('id')->name('users.update');
        Route::delete('/users/{id}', [AdminUserController::class, 'destroy'])->whereNumber('id')->name('users.destroy');

        // Manage Listings
        Route::get('/listings', [AdminListingController::class, 'index'])->name('listings.index');
        Route::get('/listings/{id}/edit', [AdminListingController::class, 'edit'])->whereNumber('id')->name('listings.edit');
        Route::put('/listings/{id}', [AdminListingController::class, 'update'])->whereNumber('id')->name('listings.update');
        Route::patch('/listings/{id}/toggle-status', [AdminListingController::class, 'toggleStatus'])->whereNumber('id')->name('listings.toggle-status');
        Route::delete('/listings/{id}', [AdminListingController::class, 'destroy'])->whereNumber('id')->name('listings.destroy');

        // Manage Categories
        Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
        Route::get('/categories/create', [AdminCategoryController::class, 'create'])->name('categories.create');
        Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
        Route::get('/categories/{id}/edit', [AdminCategoryController::class, 'edit'])->whereNumber('id')->name('categories.edit');
        Route::put('/categories/{id}', [AdminCategoryController::class, 'update'])->whereNumber('id')->name('categories.update');
        Route::delete('/categories/{id}', [AdminCategoryController::class, 'destroy'])->whereNumber('id')->name('categories.destroy');

        // Manage Reviews for a Listing
        Route::get('/listings/{id}/reviews', [AdminListingController::class, 'reviews'])->whereNumber('id')->name('listings.reviews');
        Route::patch('/reviews/{id}/toggle-visibility', [AdminListingController::class, 'toggleReviewVisibility'])->whereNumber('id')->name('reviews.toggle');
        Route::delete('/reviews/{id}', [AdminListingController::class, 'destroyReview'])->whereNumber('id')->name('reviews.destroy');

        // Promotion Plans
        Route::get('/plans', [AdminPlanController::class, 'index'])->name('plans.index');
        Route::get('/plans/create', [AdminPlanController::class, 'create'])->name('plans.create');
        Route::post('/plans', [AdminPlanController::class, 'store'])->name('plans.store');
        Route::get('/plans/{id}/edit', [AdminPlanController::class, 'edit'])->whereNumber('id')->name('plans.edit');
        Route::put('/plans/{id}', [AdminPlanController::class, 'update'])->whereNumber('id')->name('plans.update');
        Route::patch('/plans/{id}/toggle-visibility', [AdminPlanController::class, 'toggleVisibility'])->whereNumber('id')->name('plans.toggle');
        Route::delete('/plans/{id}', [AdminPlanController::class, 'destroy'])->whereNumber('id')->name('plans.destroy');
    });
        
});

require __DIR__.'/auth.php';