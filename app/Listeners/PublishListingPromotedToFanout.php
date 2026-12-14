<?php

namespace App\Listeners;

use App\Events\ListingPromoted;
use App\Services\RabbitMqPublisherService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class PublishListingPromotedToFanout
{
    public function __construct(
        private RabbitMqPublisherService $rabbitMqPublisher,
    ) {}

    /**
     * Publică evenimentul ListingPromoted pe un exchange RabbitMQ de tip fanout,
     * astfel încât toate instanțele aplicației să își invalideze cache-ul.
     */
    public function handle(ListingPromoted $event): void
    {
        try {
            $envelope = [
                'event' => 'ListingPromoted',
                'event_id' => (string) Str::uuid(),
                'origin_instance' => (string) config('rabbitmq.instance_id', gethostname() ?: 'instance-1'),
                'occurred_at' => now()->toIso8601String(),
                'payload' => [
                    'listing_id' => (int) $event->listing->id,
                    'listing_title' => (string) $event->listing->title,
                    'user_id' => $event->userId,
                    'plan_id' => $event->plan?->id,
                    'plan_name' => $event->plan?->name,
                ],
            ];

            $this->rabbitMqPublisher->publishListingPromotedEvent($envelope);
        } catch (Throwable $e) {
            Log::error('PublishListingPromotedToFanout listener failed', [
                'listing_id' => $event->listing->id,
                'user_id' => $event->userId,
                'plan_id' => $event->plan?->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
