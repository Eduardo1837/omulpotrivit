<?php

namespace App\Services;

use App\Accessors\ListingAccessor;
use App\Accessors\StatEventAccessor;
use App\Models\Listing;
use App\Models\StatEvent;
use Illuminate\Database\Eloquent\Collection;

class ListingAnalyticsService
{
    public function __construct(
        protected ListingAccessor $listingAccessor,
        protected StatEventAccessor $statEventAccessor,
        protected PromotionPlanService $promotionPlanService
    ) {
    }

    public function recordHomeImpressions(Collection $listings, ?int $viewerId = null): void
    {
        $now = now();
        $rows = [];

        foreach ($listings->values() as $index => $listing) {
            if ($viewerId !== null && (int) $listing->provider_id === $viewerId) {
                continue;
            }

            $rows[] = [
                'viewer_id' => $viewerId,
                'listing_id' => $listing->id,
                'eventType' => 'home_impression',
                'resultPosition' => $index + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $this->statEventAccessor->createMany($rows);
    }

    public function recordListingClick(Listing $listing, ?int $viewerId = null): void
    {
        if ($viewerId !== null && (int) $listing->provider_id === $viewerId) {
            return;
        }

        $this->listingAccessor->incrementViews($listing->id);
        $listing->views_count = ((int) $listing->views_count) + 1;

        $this->statEventAccessor->create([
            'viewer_id' => $viewerId,
            'listing_id' => $listing->id,
            'eventType' => 'click',
        ]);
    }

    public function recordPromotionEvent(int|string $listingId, int $userId): StatEvent
    {
        return $this->statEventAccessor->create([
            'viewer_id' => $userId,
            'listing_id' => $listingId,
            'eventType' => StatEvent::EVENT_PROMOTION,
        ]);
    }

    public function getListingAnalytics(int|string $listingId, int $days = 7): ?array
    {
        $days = max(1, $days);
        $now = now();
        $listing = $this->listingAccessor->getById($listingId);
        if (!$listing) {
            return null;
        }

        $since = $now->copy()->subDays($days - 1)->startOfDay();

        $totalImpressions = $this->statEventAccessor->countByListingAndType($listingId, StatEvent::EVENT_HOME_IMPRESSION);
        $totalClicks = $this->statEventAccessor->countByListingAndType($listingId, StatEvent::EVENT_CLICK);
        $effectiveClicks = max($totalClicks, (int) $listing->views_count);
        $avgPosition = $this->statEventAccessor->getAveragePosition($listingId, StatEvent::EVENT_HOME_IMPRESSION);

        $ctr = $totalImpressions > 0
            ? min(100.0, round(($totalClicks / $totalImpressions) * 100, 1))
            : 0.0;

        $events = $this->statEventAccessor->getEventsForListingSince($listingId, $since);

        $dailySeries = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $day = $now->copy()->subDays($i);
            $dateKey = $day->format('Y-m-d');
            $dailySeries[$dateKey] = [
                'date' => $dateKey,
                'label' => $day->format('d M'),
                'home_impressions' => 0,
                'clicks' => 0,
            ];
        }

        foreach ($events as $event) {
            $dateKey = $event->created_at?->format('Y-m-d');
            if (!$dateKey || !isset($dailySeries[$dateKey])) {
                continue;
            }
            if ($event->eventType === StatEvent::EVENT_HOME_IMPRESSION) {
                $dailySeries[$dateKey]['home_impressions']++;
            } elseif ($event->eventType === StatEvent::EVENT_CLICK) {
                $dailySeries[$dateKey]['clicks']++;
            }
        }

        $ownerPlan = $this->promotionPlanService->getUserCurrentPlan((int) $listing->provider_id);

        return [
            'listing_id' => (int) $listingId,
            'is_featured' => (bool) $listing->is_featured,
            'plan_name' => $ownerPlan?->name ?? 'Gratuit',
            'plan_price' => (float) ($ownerPlan?->price ?? 0),
            'total_home_impressions' => $totalImpressions,
            'total_clicks' => $effectiveClicks,
            'recorded_clicks' => $totalClicks,
            'ctr_percent' => $ctr,
            'avg_home_position' => $avgPosition,
            'daily_series' => array_values($dailySeries),
        ];
    }
}
