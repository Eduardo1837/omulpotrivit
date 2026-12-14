<?php

namespace App\Commands;

use InvalidArgumentException;

final class SendPromotionConfirmationEmailCommand
{
    public const COMMAND_NAME = 'SendPromotionConfirmationEmail';

    public function __construct(
        public readonly string $commandId,
        public readonly int $listingId,
        public readonly string $listingTitle,
        public readonly int $userId,
        public readonly string $recipientEmail,
        public readonly string $recipientName,
        public readonly ?string $planName,
        public readonly string $dispatchedAt,
    ) {}

    /**
     * Serializes the command into a transport-ready associative array.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'command' => self::COMMAND_NAME,
            'command_id' => $this->commandId,
            'dispatched_at' => $this->dispatchedAt,
            'payload' => [
                'listing_id' => $this->listingId,
                'listing_title' => $this->listingTitle,
                'user_id' => $this->userId,
                'recipient_email' => $this->recipientEmail,
                'recipient_name' => $this->recipientName,
                'plan_name' => $this->planName,
            ],
        ];
    }

    public function toJson(): string
    {
        return json_encode($this->toArray(), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /**
     * Reconstructs the command from a JSON message consumed from RabbitMQ.
     */
    public static function fromJson(string $json): self
    {
        $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        if (!is_array($decoded) || ($decoded['command'] ?? null) !== self::COMMAND_NAME) {
            throw new InvalidArgumentException('Unsupported or malformed command envelope.');
        }

        $payload = $decoded['payload'] ?? null;
        if (!is_array($payload)) {
            throw new InvalidArgumentException('Missing command payload.');
        }

        $recipientEmail = trim((string) ($payload['recipient_email'] ?? ''));
        if ($recipientEmail === '' || !filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Invalid or missing recipient_email in command payload.');
        }

        return new self(
            commandId: (string) ($decoded['command_id'] ?? ''),
            listingId: (int) ($payload['listing_id'] ?? 0),
            listingTitle: (string) ($payload['listing_title'] ?? ''),
            userId: (int) ($payload['user_id'] ?? 0),
            recipientEmail: $recipientEmail,
            recipientName: (string) ($payload['recipient_name'] ?? 'Utilizator'),
            planName: isset($payload['plan_name']) && $payload['plan_name'] !== '' ? (string) $payload['plan_name'] : null,
            dispatchedAt: (string) ($decoded['dispatched_at'] ?? ''),
        );
    }
}
