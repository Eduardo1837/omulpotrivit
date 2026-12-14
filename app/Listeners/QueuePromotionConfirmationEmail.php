<?php

namespace App\Listeners;

use App\Accessors\UserAccessor;
use App\Commands\SendPromotionConfirmationEmailCommand;
use App\Events\ListingPromoted;
use App\Services\RabbitMqPublisherService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class QueuePromotionConfirmationEmail
{
    public function __construct(
        private UserAccessor $userAccessor,
        private RabbitMqPublisherService $rabbitMqPublisher,
    ) {}

    /**
     * Trimite asincron în coada RabbitMQ comanda de expediere a e-mailului de confirmare,
     * fără a întârzia răspunsul HTTP către utilizator.
     */
    public function handle(ListingPromoted $event): void
    {
        try {
            $recipient = $this->userAccessor->getById($event->listing->provider_id)
                ?? $this->userAccessor->getById($event->userId);

            if (!$recipient || empty($recipient->email)) {
                Log::warning('QueuePromotionConfirmationEmail skipped: recipient email not found', [
                    'listing_id' => $event->listing->id,
                    'user_id' => $event->userId,
                ]);

                return;
            }

            $command = new SendPromotionConfirmationEmailCommand(
                commandId: (string) Str::uuid(),
                listingId: (int) $event->listing->id,
                listingTitle: (string) $event->listing->title,
                userId: (int) $recipient->id,
                recipientEmail: (string) $recipient->email,
                recipientName: (string) ($recipient->name ?: 'Utilizator'),
                planName: $event->plan?->name,
                dispatchedAt: now()->toIso8601String(),
            );

            $this->rabbitMqPublisher->publishPromotionConfirmationEmail($command);
        } catch (Throwable $e) {
            Log::error('QueuePromotionConfirmationEmail listener failed', [
                'listing_id' => $event->listing->id,
                'user_id' => $event->userId,
                'plan_id' => $event->plan?->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
