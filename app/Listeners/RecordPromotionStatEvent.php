<?php

namespace App\Listeners;

use App\Events\ListingPromoted;
use App\Services\ListingAnalyticsService;
use Illuminate\Support\Facades\Log;
use Throwable;

class RecordPromotionStatEvent
{
    public function __construct(
        private ListingAnalyticsService $analyticsService,
    ) {}

    /**
     * Înregistrează un eveniment de analytics în stat_events și scrie în log.
     */
    public function handle(ListingPromoted $event): void
    {
        try {
            $statEvent = $this->analyticsService->recordPromotionEvent($event->listing->id, $event->userId);

            Log::info('Promotion stat event recorded', [
                'stat_event_id' => $statEvent->id,
                'listing_id' => $event->listing->id,
                'user_id' => $event->userId,
                'plan_id' => $event->plan?->id,
            ]);
        } catch (Throwable $e) {
            Log::error('RecordPromotionStatEvent listener failed', [
                'listing_id' => $event->listing->id,
                'user_id' => $event->userId,
                'plan_id' => $event->plan?->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
