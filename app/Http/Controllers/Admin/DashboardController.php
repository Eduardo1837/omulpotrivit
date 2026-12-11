<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\CategoryService;
use App\Services\ListingService;
use App\Services\UserService;

class DashboardController extends Controller
{
    public function __construct(
        protected UserService $userService,
        protected ListingService $listingService,
        protected CategoryService $categoryService
    ) {
    }

    public function index()
    {
        $stats = [
            'users' => $this->userService->countUsers(),
            'listings' => $this->listingService->countAllListings(),
            'categories' => $this->categoryService->getAllCategories()->count(),
        ];

        return view('admin.dashboard', compact('stats'));
    }
}
