<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Laravel') }} - Find what you need</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

    <!-- Scripts (Tailwind) -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="antialiased bg-gray-50 text-gray-900 font-sans">

    <!-- Navigation Bar -->
    @auth
        @include('layouts.navigation')
    @else
        <nav class="bg-white border-b border-gray-100">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between h-16">
                    <div class="flex">
                        <!-- Logo -->
                        <div class="shrink-0 flex items-center">
                            <a href="{{ route('home') }}">
                                <x-application-logo class="block h-9 w-auto fill-current text-gray-800" />
                            </a>
                        </div>

                        <!-- Navigation Links -->
                        <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                            <x-nav-link :href="route('home')" :active="request()->routeIs('home')">
                                {{ __('Acasă') }}
                            </x-nav-link>

                            <x-nav-link :href="route('listings.index')" :active="request()->routeIs('listings.index') || request()->routeIs('listings.details')">
                                {{ __('Anunțuri') }}
                            </x-nav-link>
                        </div>
                    </div>

                    <!-- Guest Links -->
                    <div class="flex items-center space-x-4">
                        @if (Route::has('login'))
                            <a href="{{ route('login') }}" class="text-sm font-medium text-gray-600 hover:text-gray-900 px-3 py-2">Log in</a>
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-md transition">Register</a>
                            @endif
                        @endif
                    </div>
                </div>
            </div>
        </nav>
    @endauth

    <!-- Hero Section -->
    <div class="bg-blue-600 py-20 px-4 sm:px-6 lg:px-8 text-center text-white">
        <h1 class="text-4xl md:text-5xl font-extrabold tracking-tight mb-4">
            Find the best services & products in your city.
        </h1>
        <p class="text-lg md:text-xl text-blue-100 mb-8 max-w-2xl mx-auto">
            Browse through hundreds of listings, read reviews, and connect directly with providers.
        </p>
        <a href="{{ route('listings.index') }}" class="inline-block bg-white text-blue-600 font-bold text-lg px-8 py-3 rounded-full shadow-lg hover:bg-gray-100 transition">
            Start Exploring
        </a>
    </div>

    <!-- Categories Section -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <h2 class="text-2xl font-bold text-gray-800 mb-6">Browse by Category</h2>
        <div id="home-categories-grid" class="grid grid-cols-2 md:grid-cols-4 gap-4">
            @forelse($categories as $category)
                <a href="{{ route('listings.index', ['category_id' => $category->id]) }}" class="bg-white p-6 rounded-lg shadow-sm border border-gray-100 text-center hover:shadow-md transition cursor-pointer block">
                    <h3 class="font-semibold text-gray-800">{{ $category->name ?? 'Category ' . $category->id }}</h3>
                </a>
            @empty
                <p class="text-gray-500 col-span-4">No categories available yet.</p>
            @endforelse
        </div>
    </div>

    <!-- Recent Listings Section -->
    <div class="bg-white py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-2xl font-bold text-gray-800">Fresh Listings</h2>
                <a href="{{ route('listings.index') }}" class="text-blue-600 hover:text-blue-800 font-medium">View all &rarr;</a>
            </div>

            <div id="home-listings-grid" class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @forelse($recentListings as $listing)
                    <x-listing-card :listing="$listing" />
                @empty
                    <p class="text-gray-500 col-span-3">No listings available yet.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-gray-800 text-gray-300 py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center text-sm">
            &copy; {{ date('Y') }} {{ config('app.name', 'MyPlatform') }}. All rights reserved.
        </div>
    </footer>

</body>
</html>