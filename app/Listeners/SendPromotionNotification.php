<?php

namespace App\Listeners;

use App\Events\ListingPromoted;
use App\Services\NotificationService;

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
        $planLabel = $event->plan ? " cu planul {$event->plan->name}" : '';

        $this->notificationService->createNotification(
            $event->userId,
            'listing_promoted',
            "Anunțul \"{$event->listing->title}\" a fost promovat{$planLabel}."
        );
    }
}
