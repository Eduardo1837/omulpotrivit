<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Listing;
use App\Models\User;
use App\Services\CategoryService;
use App\Services\EntityLogService;
use App\Services\ListingService;
use App\Services\ReviewService;
use App\Services\UserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Monolog\Handler\TestHandler;
use Tests\TestCase;

class EntityLoggingTest extends TestCase
{
    use RefreshDatabase;

    protected TestHandler $testHandler;

    protected function setUp(): void
    {
        parent::setUp();

        $this->testHandler = new TestHandler();
        $logger = Log::channel(EntityLogService::CHANNEL)->getLogger();
        $logger->pushHandler($this->testHandler);
    }

    protected function tearDown(): void
    {
        $logger = Log::channel(EntityLogService::CHANNEL)->getLogger();
        $handlers = array_values(array_filter(
            $logger->getHandlers(),
            fn ($handler) => $handler !== $this->testHandler
        ));
        $logger->setHandlers($handlers);

        parent::tearDown();
    }

    protected function findEntityLog(string $entity, string $action): ?array
    {
        foreach ($this->testHandler->getRecords() as $record) {
            $context = $record->context;
            if (($context['entity'] ?? null) === $entity && ($context['action'] ?? null) === $action) {
                return [
                    'level' => strtolower($record->level->getName()),
                    'message' => $record->message,
                    'context' => $context,
                ];
            }
        }

        return null;
    }

    public function test_entities_log_channel_is_configured_as_stack_with_daily_file_and_slack(): void
    {
        $stackConfig = config('logging.channels.entities');
        $fileConfig = config('logging.channels.entities_file');
        $slackConfig = config('logging.channels.entities_slack');

        $this->assertIsArray($stackConfig);
        $this->assertSame('stack', $stackConfig['driver']);
        $this->assertTrue($stackConfig['ignore_exceptions']);
        $this->assertContains('entities_file', $stackConfig['channels']);

        $this->assertIsArray($fileConfig);
        $this->assertSame('daily', $fileConfig['driver']);
        $this->assertStringEndsWith('entities.log', str_replace('\\', '/', $fileConfig['path']));

        $this->assertIsArray($slackConfig);
        $this->assertSame('slack', $slackConfig['driver']);
        $this->assertSame('info', $slackConfig['level']);
    }

    public function test_slack_test_command_fails_gracefully_when_webhook_url_is_missing(): void
    {
        config()->set('logging.channels.entities_slack.url', null);

        $this->artisan('logs:test-slack')
            ->expectsOutput('LOG_SLACK_WEBHOOK_URL is not configured.')
            ->assertExitCode(1);
    }

    public function test_listing_operations_are_logged_to_entities_channel(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['name' => 'IT', 'description' => 'Servicii IT']);
        $listingService = app(ListingService::class);

        $listing = $listingService->createListing([
            'category_id' => $category->id,
            'title' => 'Web Dev',
            'description' => 'Desc',
            'price' => 250,
            'priceType' => 'fix',
            'city' => 'Suceava',
        ], $user->id);

        $listingService->updateListing($listing->id, ['title' => 'Web Dev Pro'], $user->id);
        $listingService->promoteListing($listing->id, $user->id);
        $listingService->toggleListingStatus($listing->id, $user->id);
        $listingService->deleteListing($listing->id, $user->id);

        $created = $this->findEntityLog(EntityLogService::ENTITY_LISTING, 'created');
        $this->assertNotNull($created);
        $this->assertSame('info', $created['level']);
        $this->assertSame('[listing.created]', $created['message']);
        $this->assertSame($listing->id, $created['context']['entity_id']);
        $this->assertSame($user->id, $created['context']['actor_id']);
        $this->assertArrayHasKey('ip', $created['context']);
        $this->assertArrayHasKey('method', $created['context']);
        $this->assertArrayHasKey('path', $created['context']);

        $this->assertNotNull($this->findEntityLog(EntityLogService::ENTITY_LISTING, 'updated'));
        $this->assertNotNull($this->findEntityLog(EntityLogService::ENTITY_LISTING, 'promoted'));
        $this->assertNotNull($this->findEntityLog(EntityLogService::ENTITY_LISTING, 'status_toggled'));
        $this->assertNotNull($this->findEntityLog(EntityLogService::ENTITY_LISTING, 'soft_deleted'));
    }

    public function test_category_and_promotion_plan_operations_are_logged(): void
    {
        $user = User::factory()->create();
        $categoryService = app(CategoryService::class);
        $listingService = app(ListingService::class);

        $category = $categoryService->createCategory(['name' => 'Design', 'description' => 'UI/UX']);
        $categoryService->updateCategory($category->id, ['name' => 'Design Pro']);
        $categoryService->deleteCategory($category->id);

        $plan = $listingService->createPromotionPlan([
            'name' => 'Pro 7 Zile',
            'price' => 29.00,
            'currency' => 'RON',
            'durationDays' => 7,
            'maxItems' => 5,
        ]);
        $listingService->updatePromotionPlan($plan->id, ['name' => 'Pro Plus']);
        $listingService->selectUserPlan($user->id, $plan->id);

        $this->assertNotNull($this->findEntityLog(EntityLogService::ENTITY_CATEGORY, 'created'));
        $this->assertNotNull($this->findEntityLog(EntityLogService::ENTITY_CATEGORY, 'updated'));
        $this->assertNotNull($this->findEntityLog(EntityLogService::ENTITY_CATEGORY, 'deleted'));

        $this->assertNotNull($this->findEntityLog(EntityLogService::ENTITY_PROMOTION_PLAN, 'created'));
        $this->assertNotNull($this->findEntityLog(EntityLogService::ENTITY_PROMOTION_PLAN, 'updated'));
        $this->assertNotNull($this->findEntityLog(EntityLogService::ENTITY_PROMOTION_PLAN, 'user_selected'));
    }

    public function test_review_operations_are_logged(): void
    {
        $provider = User::factory()->create();
        $author = User::factory()->create();
        $category = Category::create(['name' => 'Foto', 'description' => 'Evenimente']);

        $listing = Listing::create([
            'provider_id' => $provider->id,
            'category_id' => $category->id,
            'title' => 'Fotograf',
            'description' => 'Desc',
            'price' => 400,
            'priceType' => 'fix',
            'city' => 'Cluj',
            'status' => 'activ',
        ]);

        $reviewService = app(ReviewService::class);
        $review = $reviewService->createReview([
            'listing_id' => $listing->id,
            'rating' => 5,
            'comment' => 'Excelent!',
        ], $author->id);

        $reviewService->updateReview($review->id, ['comment' => 'Foarte bun!'], $author->id);
        $reviewService->hideReview($review->id, $provider->id);
        $reviewService->deleteOwnReview($review->id, $author->id);

        $this->assertNotNull($this->findEntityLog(EntityLogService::ENTITY_REVIEW, 'created'));
        $this->assertNotNull($this->findEntityLog(EntityLogService::ENTITY_REVIEW, 'updated'));
        $this->assertNotNull($this->findEntityLog(EntityLogService::ENTITY_REVIEW, 'hidden'));
        $this->assertNotNull($this->findEntityLog(EntityLogService::ENTITY_REVIEW, 'deleted'));
    }

    public function test_user_service_and_breeze_profile_operations_are_logged(): void
    {
        $userService = app(UserService::class);

        $user = $userService->createUser([
            'name' => 'Log Test User',
            'email' => 'loguser@example.com',
            'password' => 'secret1234',
            'role' => 'user',
        ]);

        $userService->updateUser($user->id, ['name' => 'Log Test User 2']);

        $this->actingAs($user)
            ->patch('/profile', [
                'name' => 'Profile Logged Name',
                'email' => $user->email,
            ])
            ->assertRedirect('/profile');

        $this->assertNotNull($this->findEntityLog(EntityLogService::ENTITY_USER, 'created'));
        $this->assertNotNull($this->findEntityLog(EntityLogService::ENTITY_USER, 'updated'));

        $profileUpdated = $this->findEntityLog(EntityLogService::ENTITY_USER, 'profile_updated');
        $this->assertNotNull($profileUpdated);
        $this->assertSame($user->id, $profileUpdated['context']['entity_id']);
        $this->assertSame('PATCH', $profileUpdated['context']['method']);
        $this->assertSame('profile', $profileUpdated['context']['path']);
    }

    public function test_sensitive_fields_are_redacted_in_entity_logs(): void
    {
        $entityLog = app(EntityLogService::class);

        $entityLog->info(EntityLogService::ENTITY_USER, 'security_check', 99, [
            'email' => 'safe@example.com',
            'password' => 'plain-secret',
            'nested' => [
                'token' => 'abc-123',
                'api_key' => 'xyz-789',
            ],
        ]);

        $entry = $this->findEntityLog(EntityLogService::ENTITY_USER, 'security_check');
        $this->assertNotNull($entry);
        $this->assertSame('safe@example.com', $entry['context']['details']['email']);
        $this->assertSame('[REDACTED]', $entry['context']['details']['password']);
        $this->assertSame('[REDACTED]', $entry['context']['details']['nested']['token']);
        $this->assertSame('[REDACTED]', $entry['context']['details']['nested']['api_key']);
    }
}
