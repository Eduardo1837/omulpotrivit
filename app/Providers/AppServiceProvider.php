<?php

namespace App\Providers;

use App\Services\CategoryService;
use App\Services\EntityCacheService;
use App\Services\EntityLogService;
use App\Services\ListingService;
use App\Services\PromotionPlanService;
use App\Services\ReviewService;
use App\Services\UserService;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Comutarea duratei de viață a serviciului injectat (Laborator 10 - Exercițiul 3):
        // - Transient (instanță nouă la fiecare rezolvare): $this->app->bind(ListingService::class);
        // - Scoped (o singură instanță per cerere HTTP / scope): $this->app->scoped(ListingService::class);
        // - Singleton (o singură instanță pe toată durata de viață a aplicației): $this->app->singleton(ListingService::class);
        $this->app->scoped(EntityCacheService::class);
        $this->app->scoped(EntityLogService::class);
        $this->app->scoped(ListingService::class);
        $this->app->scoped(PromotionPlanService::class);
        $this->app->scoped(CategoryService::class);
        $this->app->scoped(ReviewService::class);
        $this->app->scoped(UserService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('layouts.navigation', function ($view) {
            $currentPlan = null;
            if (auth()->check() && auth()->user()?->role !== 'admin') {
                $currentPlan = app(PromotionPlanService::class)->getUserCurrentPlan(auth()->id());
            }

            $view->with('currentUserPlan', $currentPlan);
        });
    }
}
