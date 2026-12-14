<?php

namespace Tests\Feature;

use App\Accessors\UserAccessor;
use App\Models\AppNotification;
use App\Models\Category;
use App\Models\Listing;
use App\Models\Promotion;
use App\Models\PromotionPlan;
use App\Models\User;
use App\Services\CategoryService;
use App\Services\ListingService;
use App\Services\PromotionPlanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityAndRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_stateful_spa_logout_does_not_crash_on_transient_token(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/logout')
            ->assertStatus(200);
    }

    public function test_promote_api_rejects_null_deleted_and_hidden_plans(): void
    {
        $owner = User::factory()->create(['role' => 'user']);
        $category = Category::create(['name' => 'IT', 'description' => 'IT']);
        $listing = Listing::create([
            'provider_id' => $owner->id,
            'category_id' => $category->id,
            'title' => 'Test Listing',
            'description' => 'Desc',
            'price' => 100,
            'priceType' => 'fix',
            'city' => 'Suceava',
            'status' => 'activ',
            'is_featured' => false,
        ]);

        $deletedPlan = PromotionPlan::create([
            'name' => 'Deleted Plan',
            'price' => 29,
            'currency' => 'RON',
            'durationDays' => 7,
            'maxItems' => 5,
            'is_deleted' => true,
        ]);

        $hiddenPlan = PromotionPlan::create([
            'name' => 'Hidden Plan',
            'price' => 29,
            'currency' => 'RON',
            'durationDays' => 7,
            'maxItems' => 5,
            'is_hidden' => true,
        ]);

        $this->actingAs($owner)
            ->postJson("/api/listings/{$listing->id}/promote", [])
            ->assertStatus(422);

        $this->actingAs($owner)
            ->postJson("/api/listings/{$listing->id}/promote", ['plan_id' => $deletedPlan->id])
            ->assertStatus(422);

        $this->actingAs($owner)
            ->postJson("/api/listings/{$listing->id}/promote", ['plan_id' => $hiddenPlan->id])
            ->assertStatus(422);

        $this->assertDatabaseHas('listings', [
            'id' => $listing->id,
            'is_featured' => 0,
        ]);
    }

    public function test_user_cannot_bypass_free_quota_via_toggle_status_reactivation(): void
    {
        $owner = User::factory()->create(['role' => 'user']);
        $category = Category::create(['name' => 'IT', 'description' => 'IT']);

        $first = Listing::create([
            'provider_id' => $owner->id,
            'category_id' => $category->id,
            'title' => 'Free 1',
            'description' => 'Desc',
            'price' => 100,
            'priceType' => 'fix',
            'city' => 'Suceava',
            'status' => 'inactiv',
            'is_featured' => false,
        ]);

        Listing::create([
            'provider_id' => $owner->id,
            'category_id' => $category->id,
            'title' => 'Free 2',
            'description' => 'Desc',
            'price' => 120,
            'priceType' => 'fix',
            'city' => 'Suceava',
            'status' => 'activ',
            'is_featured' => false,
        ]);

        $this->actingAs($owner)
            ->patchJson("/api/listings/{$first->id}/toggle-status")
            ->assertStatus(422);

        $this->assertDatabaseHas('listings', [
            'id' => $first->id,
            'status' => 'inactiv',
        ]);
    }

    public function test_expired_promotion_is_not_treated_as_active_plan(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $freePlan = PromotionPlan::create([
            'name' => 'Free',
            'price' => 0,
            'currency' => 'RON',
            'durationDays' => 0,
            'maxItems' => 1,
        ]);
        $paidPlan = PromotionPlan::create([
            'name' => 'Pro 7 Days',
            'price' => 29,
            'currency' => 'RON',
            'durationDays' => 7,
            'maxItems' => 5,
        ]);

        Promotion::create([
            'plan_id' => $paidPlan->id,
            'user_id' => $user->id,
            'listing_id' => null,
            'startsAt' => now()->subDays(10),
            'endsAt' => now()->subDays(3),
            'status' => 'ACTIVE',
        ]);

        $currentPlan = app(PromotionPlanService::class)->getUserCurrentPlan($user->id);
        $this->assertSame($freePlan->id, $currentPlan?->id);
    }

    public function test_soft_deleted_plan_does_not_downgrade_active_subscriber(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        PromotionPlan::create([
            'name' => 'Free',
            'price' => 0,
            'currency' => 'RON',
            'durationDays' => 0,
            'maxItems' => 1,
        ]);
        $paidPlan = PromotionPlan::create([
            'name' => 'Legacy Pro',
            'price' => 39,
            'currency' => 'RON',
            'durationDays' => 14,
            'maxItems' => 5,
        ]);

        $planService = app(PromotionPlanService::class);
        $planService->selectUserPlan($user->id, $paidPlan->id);
        $planService->deletePromotionPlan($paidPlan->id);

        $currentPlan = $planService->getUserCurrentPlan($user->id);
        $this->assertSame($paidPlan->id, $currentPlan?->id);
    }

    public function test_category_with_soft_deleted_listings_cannot_be_hard_deleted_and_cycles_are_blocked(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $parent = Category::create(['name' => 'Parent']);
        $child = Category::create(['name' => 'Child', 'parent_id' => $parent->id]);

        Listing::create([
            'provider_id' => $user->id,
            'category_id' => $child->id,
            'title' => 'Deleted Listing',
            'description' => 'Desc',
            'price' => 50,
            'priceType' => 'fix',
            'city' => 'Iași',
            'status' => 'deleted',
        ]);

        $categoryService = app(CategoryService::class);

        $this->assertFalse($categoryService->deleteCategory($child->id));
        $this->assertDatabaseHas('categories', ['id' => $child->id]);

        $this->assertFalse($categoryService->updateCategory($parent->id, ['parent_id' => $child->id]));
    }

    public function test_admin_cannot_self_demote_or_delete_own_profile(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->put(route('admin.users.update', $admin->id), [
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => 'user',
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'admin']);

        $this->actingAs($admin)
            ->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_user_accessor_update_profile_ignores_role_escalation(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        app(UserAccessor::class)->updateProfile($user->id, [
            'name' => 'Updated Name',
            'role' => 'admin',
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Name',
            'role' => 'user',
        ]);
    }

    public function test_listing_gallery_enforces_total_8_image_cap_and_track_zero_skips_click(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create(['role' => 'user']);
        $category = Category::create(['name' => 'Design']);
        $listing = Listing::create([
            'provider_id' => $owner->id,
            'category_id' => $category->id,
            'title' => 'Gallery Test',
            'description' => 'Desc',
            'price' => 100,
            'priceType' => 'fix',
            'city' => 'Cluj',
            'status' => 'activ',
        ]);

        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $files = [];
        for ($i = 0; $i < 6; $i++) {
            $files[] = UploadedFile::fake()->createWithContent("img{$i}.png", $tinyPng);
        }

        $this->actingAs($owner)
            ->putJson("/api/listings/{$listing->id}", ['images' => $files])
            ->assertStatus(200);

        $moreFiles = [];
        for ($i = 0; $i < 3; $i++) {
            $moreFiles[] = UploadedFile::fake()->createWithContent("extra{$i}.png", $tinyPng);
        }

        $this->actingAs($owner)
            ->putJson("/api/listings/{$listing->id}", ['images' => $moreFiles])
            ->assertStatus(422);

        $viewer = User::factory()->create(['role' => 'user']);
        $this->actingAs($viewer)
            ->getJson("/api/listings/{$listing->id}?track=0")
            ->assertStatus(200);

        $this->assertDatabaseHas('listings', [
            'id' => $listing->id,
            'views_count' => 0,
        ]);
    }

    public function test_notifications_unread_count_is_accurate_beyond_50_items(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        for ($i = 0; $i < 55; $i++) {
            AppNotification::create([
                'user_id' => $user->id,
                'kind' => 'info',
                'message' => "Msg {$i}",
                'isRead' => false,
            ]);
        }

        $this->actingAs($user)
            ->getJson('/api/notifications')
            ->assertStatus(200)
            ->assertJsonPath('unread_count', 55);
    }

    public function test_admin_api_can_toggle_and_delete_other_users_listing(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create(['role' => 'user']);
        $category = Category::create(['name' => 'Auto']);
        $listing = Listing::create([
            'provider_id' => $owner->id,
            'category_id' => $category->id,
            'title' => 'User Listing',
            'description' => 'Desc',
            'price' => 100,
            'priceType' => 'fix',
            'city' => 'Iași',
            'status' => 'activ',
        ]);

        $this->actingAs($admin)
            ->patchJson("/api/listings/{$listing->id}/toggle-status")
            ->assertStatus(200)
            ->assertJsonPath('listing.status', 'Inactiv');

        $this->actingAs($admin)
            ->deleteJson("/api/listings/{$listing->id}", ['confirm_delete' => 'delete'])
            ->assertStatus(200);

        $this->assertDatabaseHas('listings', [
            'id' => $listing->id,
            'status' => 'deleted',
        ]);
    }
}
