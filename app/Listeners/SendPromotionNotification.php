<?php

namespace App\Listeners;

use App\Events\ListingPromoted;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendPromotionNotification
{
    public function __construct(
        private NotificationService $notificationService,
    ) {}

    /**
     * Salvează o notificare în aplicație atunci când un anunț este promovat.
     */
    public function handle(ListingPromoted $event): void
    {
        try {
            $planLabel = $event->plan ? " cu planul {$event->plan->name}" : '';

            $this->notificationService->createNotification(
                $event->userId,
                'listing_promoted',
                "Anunțul \"{$event->listing->title}\" a fost promovat{$planLabel}."
            );
        } catch (Throwable $e) {
            Log::error('SendPromotionNotification listener failed', [
                'listing_id' => $event->listing->id,
                'user_id' => $event->userId,
                'plan_id' => $event->plan?->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
