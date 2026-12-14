<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Listing;
use App\Models\PromotionPlan;
use App\Models\User;
use App\Services\CategoryService;
use App\Services\EntityCacheService;
use App\Services\ListingService;
use App\Services\ReviewService;
use App\Services\UserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class EntityCachingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_listing_queries_are_cached_and_reset_on_listing_mutations(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['name' => 'IT & Programare', 'description' => 'Servicii IT']);

        $listingService = app(ListingService::class);
        $entityCache = app(EntityCacheService::class);

        $listing = $listingService->createListing([
            'category_id' => $category->id,
            'title' => 'Initial Listing Title',
            'description' => 'Desc',
            'price' => 150,
            'priceType' => 'fix',
            'city' => 'Suceava',
        ], $user->id);

        // Warm multiple listing cache keys including custom limit & single-entity lookups
        $this->assertCount(1, $listingService->getHomeListings(6));
        $this->assertCount(1, $listingService->getHomeListings(2));
        $this->assertCount(1, $listingService->getAllActiveListings());
        $this->assertSame(1, $listingService->countAllListings());
        $this->assertNotNull($listingService->getActiveListingById($listing->id));
        $this->assertCount(1, $listingService->getActiveListingsByCategory($category->id));
        $this->assertCount(1, $listingService->getUserListings($user->id));

        $this->assertTrue($entityCache->has(EntityCacheService::ENTITY_LISTINGS, 'home.6'));
        $this->assertTrue($entityCache->has(EntityCacheService::ENTITY_LISTINGS, 'home.2'));
        $this->assertTrue($entityCache->has(EntityCacheService::ENTITY_LISTINGS, "active.id.{$listing->id}"));
        $this->assertTrue($entityCache->has(EntityCacheService::ENTITY_LISTINGS, "active.category.{$category->id}"));

        // Update listing -> resets all listing cache keys (including custom limits & byId)
        $listingService->updateListing($listing->id, ['title' => 'Updated Listing Title'], $user->id);

        $this->assertFalse($entityCache->has(EntityCacheService::ENTITY_LISTINGS, 'home.6'));
        $this->assertFalse($entityCache->has(EntityCacheService::ENTITY_LISTINGS, 'home.2'));
        $this->assertFalse($entityCache->has(EntityCacheService::ENTITY_LISTINGS, "active.id.{$listing->id}"));

        $refreshed = $listingService->getActiveListingById($listing->id);
        $this->assertSame('Updated Listing Title', $refreshed?->title);

        // Toggle status -> resets cache and hides from active queries
        $listingService->toggleListingStatus($listing->id, $user->id);
        $this->assertFalse($entityCache->has(EntityCacheService::ENTITY_LISTINGS, "active.id.{$listing->id}"));
        $this->assertNull($listingService->getActiveListingById($listing->id));
    }

    public function test_category_mutation_invalidates_category_and_listing_caches(): void
    {
        $user = User::factory()->create();
        $categoryService = app(CategoryService::class);
        $listingService = app(ListingService::class);
        $entityCache = app(EntityCacheService::class);

        $category = $categoryService->createCategory([
            'name' => 'Original Category',
            'description' => 'Desc',
        ]);

        $listingService->createListing([
            'category_id' => $category->id,
            'title' => 'Service Under Category',
            'description' => 'Desc',
            'price' => 200,
            'priceType' => 'fix',
            'city' => 'Cluj',
        ], $user->id);

        // Warm both category and listing caches
        $this->assertSame('Original Category', $categoryService->getCategoryById($category->id)?->name);
        $this->assertSame('Original Category', $listingService->getHomeListings()->first()?->category?->name);
        $this->assertTrue($entityCache->has(EntityCacheService::ENTITY_CATEGORIES, "id.{$category->id}"));
        $this->assertTrue($entityCache->has(EntityCacheService::ENTITY_LISTINGS, 'home.6'));

        // Update category -> must cascade to listings cache as well
        $categoryService->updateCategory($category->id, ['name' => 'Renamed Category']);

        $this->assertFalse($entityCache->has(EntityCacheService::ENTITY_CATEGORIES, "id.{$category->id}"));
        $this->assertFalse($entityCache->has(EntityCacheService::ENTITY_LISTINGS, 'home.6'));
        $this->assertSame('Renamed Category', $listingService->getHomeListings()->first()?->category?->name);
    }

    public function test_promotion_plan_queries_are_cached_and_reset_on_plan_mutations_and_selection(): void
    {
        $user = User::factory()->create();
        $listingService = app(ListingService::class);
        $entityCache = app(EntityCacheService::class);

        $freePlan = $listingService->createPromotionPlan([
            'name' => 'Gratuit',
            'price' => 0,
            'currency' => 'RON',
            'durationDays' => 0,
            'maxItems' => 1,
        ]);

        $proPlan = $listingService->createPromotionPlan([
            'name' => 'Pro 7 Zile',
            'price' => 29.00,
            'currency' => 'RON',
            'durationDays' => 7,
            'maxItems' => 5,
        ]);

        // Warm plan caches
        $this->assertCount(2, $listingService->getPromotionPlans());
        $this->assertSame('Pro 7 Zile', $listingService->getPromotionPlanById($proPlan->id)?->name);
        $this->assertSame($freePlan->id, $listingService->getUserCurrentPlan($user->id)?->id);

        $this->assertTrue($entityCache->has(EntityCacheService::ENTITY_PROMOTION_PLANS, 'visible.all'));
        $this->assertTrue($entityCache->has(EntityCacheService::ENTITY_PROMOTION_PLANS, "id.{$proPlan->id}"));
        $this->assertTrue($entityCache->has(EntityCacheService::ENTITY_PROMOTION_PLANS, "user_current_plan.{$user->id}"));

        // Update plan -> resets plan caches
        $listingService->updatePromotionPlan($proPlan->id, ['name' => 'Pro Plus']);
        $this->assertFalse($entityCache->has(EntityCacheService::ENTITY_PROMOTION_PLANS, "id.{$proPlan->id}"));
        $this->assertSame('Pro Plus', $listingService->getPromotionPlanById($proPlan->id)?->name);

        // Select plan -> resets user current plan cache
        $listingService->selectUserPlan($user->id, $proPlan->id);
        $this->assertFalse($entityCache->has(EntityCacheService::ENTITY_PROMOTION_PLANS, "user_current_plan.{$user->id}"));
        $this->assertSame($proPlan->id, $listingService->getUserCurrentPlan($user->id)?->id);
    }

    public function test_review_queries_are_cached_by_page_and_reset_on_review_mutations(): void
    {
        $provider = User::factory()->create();
        $author1 = User::factory()->create();
        $author2 = User::factory()->create();
        $category = Category::create(['name' => 'Design', 'description' => 'UI']);

        $listing = Listing::create([
            'provider_id' => $provider->id,
            'category_id' => $category->id,
            'title' => 'Design Service',
            'description' => 'Desc',
            'price' => 300,
            'priceType' => 'fix',
            'city' => 'Iasi',
            'status' => 'activ',
        ]);

        $reviewService = app(ReviewService::class);
        $listingService = app(ListingService::class);
        $entityCache = app(EntityCacheService::class);

        $review1 = $reviewService->createReview([
            'listing_id' => $listing->id,
            'rating' => 5,
            'comment' => 'First review',
        ], $author1->id);

        $reviewService->createReview([
            'listing_id' => $listing->id,
            'rating' => 4,
            'comment' => 'Second review',
        ], $author2->id);

        // Warm page 1 and page 2 caches + listing reviews + user listings
        Paginator::currentPageResolver(fn () => 1);
        $page1 = $reviewService->getVisibleReviewsPaginated(1);
        Paginator::currentPageResolver(fn () => 2);
        $page2 = $reviewService->getVisibleReviewsPaginated(1);
        Paginator::currentPageResolver(fn () => 1);

        $this->assertNotEquals($page1->first()->id, $page2->first()->id);
        $this->assertCount(2, $reviewService->getReviewsForListing($listing->id));
        $this->assertCount(1, $listingService->getUserListings($provider->id));

        $this->assertTrue($entityCache->has(EntityCacheService::ENTITY_REVIEWS, 'visible.paginated.per.1.page.1'));
        $this->assertTrue($entityCache->has(EntityCacheService::ENTITY_REVIEWS, 'visible.paginated.per.1.page.2'));
        $this->assertTrue($entityCache->has(EntityCacheService::ENTITY_REVIEWS, "listing.{$listing->id}.visible"));
        $this->assertTrue($entityCache->has(EntityCacheService::ENTITY_LISTINGS, "user.{$provider->id}.active"));

        // Hiding a review invalidates both review pages and listing caches
        $reviewService->hideReview($review1->id, $provider->id);

        $this->assertFalse($entityCache->has(EntityCacheService::ENTITY_REVIEWS, 'visible.paginated.per.1.page.1'));
        $this->assertFalse($entityCache->has(EntityCacheService::ENTITY_REVIEWS, 'visible.paginated.per.1.page.2'));
        $this->assertFalse($entityCache->has(EntityCacheService::ENTITY_LISTINGS, "user.{$provider->id}.active"));
        $this->assertCount(1, $reviewService->getReviewsForListing($listing->id));
    }

    public function test_user_queries_are_cached_and_reset_on_service_and_breeze_mutations(): void
    {
        $userService = app(UserService::class);
        $listingService = app(ListingService::class);
        $entityCache = app(EntityCacheService::class);

        $user = $userService->createUser([
            'name' => 'Initial User Name',
            'email' => 'cacheuser@example.com',
            'password' => 'password123',
            'role' => 'user',
        ]);

        $category = Category::create(['name' => 'Constructii', 'description' => 'Casa']);
        $listingService->createListing([
            'category_id' => $category->id,
            'title' => 'Renovare',
            'description' => 'Desc',
            'price' => 500,
            'priceType' => 'fix',
            'city' => 'Suceava',
        ], $user->id);

        // Warm user & listing caches
        $this->assertSame('Initial User Name', $userService->getUserById($user->id)?->name);
        $this->assertSame(1, $userService->countUsers());
        $this->assertCount(1, $userService->getAllUsersWithListings());
        $this->assertCount(1, $listingService->getHomeListings());

        $this->assertTrue($entityCache->has(EntityCacheService::ENTITY_USERS, "id.{$user->id}"));
        $this->assertTrue($entityCache->has(EntityCacheService::ENTITY_USERS, 'count'));
        $this->assertTrue($entityCache->has(EntityCacheService::ENTITY_LISTINGS, 'home.6'));

        // Updating user via UserService invalidates users and listings caches
        $userService->updateUser($user->id, ['name' => 'Admin Updated Name']);
        $this->assertFalse($entityCache->has(EntityCacheService::ENTITY_USERS, "id.{$user->id}"));
        $this->assertFalse($entityCache->has(EntityCacheService::ENTITY_LISTINGS, 'home.6'));
        $this->assertSame('Admin Updated Name', $userService->getUserById($user->id)?->name);

        // Updating profile via Breeze ProfileController also invalidates users cache
        $this->actingAs($user)
            ->patch('/profile', [
                'name' => 'Breeze Profile Name',
                'email' => $user->email,
            ])
            ->assertRedirect('/profile');

        $this->assertFalse($entityCache->has(EntityCacheService::ENTITY_USERS, "id.{$user->id}"));
        $this->assertSame('Breeze Profile Name', $userService->getUserById($user->id)?->name);
    }

    public function test_listing_click_views_increment_does_not_invalidate_listings_cache(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $category = Category::create(['name' => 'Foto', 'description' => 'Evenimente']);

        $listingService = app(ListingService::class);
        $entityCache = app(EntityCacheService::class);

        $listing = $listingService->createListing([
            'category_id' => $category->id,
            'title' => 'Fotograf Nunta',
            'description' => 'Desc',
            'price' => 1000,
            'priceType' => 'fix',
            'city' => 'Bucuresti',
        ], $owner->id);

        // Warm caches
        $listingService->getHomeListings();
        $listingService->getActiveListingById($listing->id);
        $versionBefore = $entityCache->getVersion(EntityCacheService::ENTITY_LISTINGS);

        // Click increments views_count without busting listings cache
        $listingService->recordListingClick($listing, $viewer->id);

        $this->assertSame($versionBefore, $entityCache->getVersion(EntityCacheService::ENTITY_LISTINGS));
        $this->assertTrue($entityCache->has(EntityCacheService::ENTITY_LISTINGS, 'home.6'));
        $this->assertTrue($entityCache->has(EntityCacheService::ENTITY_LISTINGS, "active.id.{$listing->id}"));
    }

    public function test_entity_cache_invalidation_emits_structured_log(): void
    {
        Log::spy();

        $entityCache = app(EntityCacheService::class);
        $invalidated = $entityCache->invalidate(EntityCacheService::ENTITY_CATEGORIES, ['action' => 'test']);

        $this->assertContains(EntityCacheService::ENTITY_CATEGORIES, $invalidated);
        $this->assertContains(EntityCacheService::ENTITY_LISTINGS, $invalidated);

        Log::shouldHaveReceived('info')->withArgs(function (string $message, array $context) {
            return $message === 'Entity cache invalidated'
                && ($context['entity'] ?? null) === EntityCacheService::ENTITY_CATEGORIES
                && in_array(EntityCacheService::ENTITY_LISTINGS, $context['invalidated_entities'] ?? [], true);
        })->once();
    }
}
