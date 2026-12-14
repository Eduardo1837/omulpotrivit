<?php

namespace App\Listeners;

use App\Events\ReviewCreated;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendReviewNotification
{
    public function __construct(
        private NotificationService $notificationService,
    ) {}

    /**
     * Trimite o notificare proprietarului anunțului atunci când primește o recenzie.
     */
    public function handle(ReviewCreated $event): void
    {
        try {
            $review = $event->review->loadMissing(['listing', 'author']);
            $listing = $review->listing;

            if (!$listing || (int) $listing->provider_id === (int) $review->author_id) {
                return;
            }

            $authorName = $review->author?->name ?? 'Un utilizator';

            $this->notificationService->createNotification(
                $listing->provider_id,
                'review_received',
                "{$authorName} a lăsat o recenzie ({$review->rating}★) la anunțul \"{$listing->title}\"."
            );
        } catch (Throwable $e) {
            Log::error('SendReviewNotification listener failed', [
                'review_id' => $event->review->id,
                'listing_id' => $event->review->listing_id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
