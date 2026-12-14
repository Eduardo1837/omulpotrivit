<?php

namespace Tests\Feature;

use App\Console\Commands\ConsumeRabbitMqEventsCommand;
use App\Events\ListingPromoted;
use App\Models\AppNotification;
use App\Models\Category;
use App\Models\Listing;
use App\Models\PromotionPlan;
use App\Models\StatEvent;
use App\Models\User;
use App\Services\EntityCacheService;
use App\Services\RabbitMqPublisherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class RabbitMqFanoutEventTest extends TestCase
{
    use RefreshDatabase;

    public function test_listing_promoted_broadcasts_event_to_fanout_and_multiple_instances_invalidate_cache(): void
    {
        Cache::flush();

        $user = User::factory()->create();
        $category = Category::create(['name' => 'IT', 'description' => 'Programare']);
        $plan = PromotionPlan::create([
            'name' => 'Pro 7 Days',
            'price' => 29.00,
            'currency' => 'RON',
            'durationDays' => 7,
            'maxItems' => 5,
        ]);
        $listing = Listing::create([
            'provider_id' => $user->id,
            'category_id' => $category->id,
            'title' => 'Dezvoltare Web Laravel',
            'description' => 'Servicii web',
            'price' => 400,
            'priceType' => 'fix',
            'city' => 'Suceava',
            'status' => 'activ',
            'is_featured' => true,
        ]);

        $capturedEnvelope = null;
        $publisherMock = Mockery::mock(RabbitMqPublisherService::class);
        $publisherMock->shouldReceive('publishPromotionConfirmationEmail')->once()->andReturn(true);
        $publisherMock
            ->shouldReceive('publishListingPromotedEvent')
            ->once()
            ->withArgs(function (array $envelope) use (&$capturedEnvelope, $listing, $user, $plan) {
                $capturedEnvelope = $envelope;

                return ($envelope['event'] ?? null) === 'ListingPromoted'
                    && ($envelope['payload']['listing_id'] ?? null) === $listing->id
                    && ($envelope['payload']['user_id'] ?? null) === $user->id
                    && ($envelope['payload']['plan_name'] ?? null) === $plan->name;
            })
            ->andReturn(true);

        $this->app->instance(RabbitMqPublisherService::class, $publisherMock);

        ListingPromoted::dispatch($listing, $user->id, $plan);

        $this->assertIsArray($capturedEnvelope);
        $jsonPayload = json_encode($capturedEnvelope, JSON_THROW_ON_ERROR);

        // Simulate 2 independent application instances receiving the same fanout broadcast
        $entityCache = app(EntityCacheService::class);
        $consumer = app(ConsumeRabbitMqEventsCommand::class);

        foreach (['instance-A', 'instance-B'] as $instanceId) {
            $entityCache->remember(EntityCacheService::ENTITY_LISTINGS, 'home.6', fn () => ['cached-on-' . $instanceId]);
            $this->assertTrue($entityCache->has(EntityCacheService::ENTITY_LISTINGS, 'home.6'));

            $result = $consumer->processEventPayload($jsonPayload, $instanceId);

            $this->assertSame('ListingPromoted', $result['event']);
            $this->assertSame($listing->id, $result['listing_id']);
            $this->assertSame($instanceId, $result['instance_id']);
            $this->assertFalse($entityCache->has(EntityCacheService::ENTITY_LISTINGS, 'home.6'));
        }
    }

    public function test_fanout_publish_failure_is_logged_and_does_not_stop_other_listeners(): void
    {
        Log::spy();

        $user = User::factory()->create();
        $category = Category::create(['name' => 'Foto', 'description' => 'Video']);
        $listing = Listing::create([
            'provider_id' => $user->id,
            'category_id' => $category->id,
            'title' => 'Fotograf Evenimente',
            'description' => 'Desc',
            'price' => 500,
            'priceType' => 'fix',
            'city' => 'Cluj',
            'status' => 'activ',
            'is_featured' => true,
        ]);

        $publisherMock = Mockery::mock(RabbitMqPublisherService::class);
        $publisherMock->shouldReceive('publishPromotionConfirmationEmail')->once()->andReturn(true);
        $publisherMock
            ->shouldReceive('publishListingPromotedEvent')
            ->once()
            ->andThrow(new RuntimeException('Fanout exchange unreachable'));
        $this->app->instance(RabbitMqPublisherService::class, $publisherMock);

        ListingPromoted::dispatch($listing, $user->id, null);

        $this->assertSame(1, AppNotification::where('user_id', $user->id)->where('kind', 'listing_promoted')->count());
        $this->assertSame(1, StatEvent::where('listing_id', $listing->id)->where('eventType', 'promovare')->count());

        Log::shouldHaveReceived('error')->withArgs(function (string $message, array $context) use ($listing) {
            return $message === 'PublishListingPromotedToFanout listener failed'
                && ($context['listing_id'] ?? null) === $listing->id
                && ($context['error'] ?? null) === 'Fanout exchange unreachable';
        })->once();
    }

    public function test_fanout_consumer_rejects_malformed_event_payload(): void
    {
        $consumer = app(ConsumeRabbitMqEventsCommand::class);

        $this->expectException(InvalidArgumentException::class);
        $consumer->processEventPayload(json_encode(['event' => 'SomethingElse']), 'instance-A');
    }
}
