<?php

namespace App\Console\Commands;

use App\Services\EntityCacheService;
use App\Services\RabbitMqPublisherService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use JsonException;
use PhpAmqpLib\Exception\AMQPTimeoutException;
use PhpAmqpLib\Message\AMQPMessage;
use Throwable;

class ConsumeRabbitMqEventsCommand extends Command
{
    protected $signature = 'rabbitmq:consume-events
                            {--instance= : Unique identifier for this application instance}';

    protected $description = 'Subscribes this application instance to the RabbitMQ fanout exchange and invalidates local cache on ListingPromoted events.';

    public function __construct(
        private RabbitMqPublisherService $rabbitMqPublisher,
        private EntityCacheService $entityCache,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $instanceId = trim((string) ($this->option('instance') ?: config('rabbitmq.instance_id', gethostname() ?: 'instance-1')));
        $exchange = (string) config('rabbitmq.exchanges.events_fanout', 'omulpotrivit.events.fanout');

        $rabbitConfig = array_merge(config('rabbitmq', []), [
            'connection_timeout' => (float) config('rabbitmq.connection_timeout', 5.0),
            'read_write_timeout' => 130.0,
            'heartbeat' => 60,
        ]);

        $resolved = RabbitMqPublisherService::resolveConnectionParams($rabbitConfig);
        $protocol = $resolved['ssl'] ? 'amqps' : 'amqp';

        $this->info("[{$instanceId}] Connecting to {$protocol}://{$resolved['host']}:{$resolved['port']} (vhost: {$resolved['vhost']})...");

        try {
            $connection = $this->rabbitMqPublisher->createConnection($rabbitConfig);
        } catch (Throwable $e) {
            $this->error("[{$instanceId}] Could not connect to RabbitMQ: {$e->getMessage()}");

            return self::FAILURE;
        }

        $channel = $connection->channel();
        $channel->exchange_declare($exchange, 'fanout', false, true, false);

        // Each application instance declares its own exclusive, auto-delete queue bound to the fanout exchange.
        [$queueName] = $channel->queue_declare('', false, false, true, true);
        $channel->queue_bind($queueName, $exchange);

        $this->info("[{$instanceId}] Subscribed to fanout exchange '{$exchange}' via exclusive queue '{$queueName}'. Press Ctrl+C to exit.");

        $callback = function (AMQPMessage $message) use ($instanceId): void {
            $deliveryTag = $message->delivery_info['delivery_tag'];
            $msgChannel = $message->delivery_info['channel'];

            try {
                $result = $this->processEventPayload($message->getBody(), $instanceId);
                $msgChannel->basic_ack($deliveryTag);

                $this->line(sprintf(
                    '[%s][OK] Received %s (listing #%d, origin=%s) -> listings cache invalidated.',
                    $instanceId,
                    $result['event'],
                    $result['listing_id'],
                    $result['origin_instance']
                ));
            } catch (InvalidArgumentException|JsonException $e) {
                $msgChannel->basic_nack($deliveryTag, false, false);
                $this->warn("[{$instanceId}][REJECT] Malformed event discarded: {$e->getMessage()}");
            } catch (Throwable $e) {
                $msgChannel->basic_nack($deliveryTag, false, true);
                Log::error('Fanout event consumer failed to process message', [
                    'instance_id' => $instanceId,
                    'error' => $e->getMessage(),
                ]);
                $this->error("[{$instanceId}][RETRY] Processing failed: {$e->getMessage()}");
            }
        };

        $channel->basic_consume($queueName, '', false, false, false, false, $callback);

        try {
            while (count($channel->callbacks) > 0) {
                try {
                    $channel->wait(null, false, 30);
                } catch (AMQPTimeoutException) {
                    $connection->getIO()->check_heartbeat();
                }
            }
        } catch (Throwable $e) {
            $this->error("[{$instanceId}][STOP] Event consumer stopped: {$e->getMessage()}");

            return self::FAILURE;
        } finally {
            try {
                $channel->close();
            } catch (Throwable) {
            }
            try {
                if ($connection->isConnected()) {
                    $connection->close();
                }
            } catch (Throwable) {
            }
        }

        return self::SUCCESS;
    }

    /**
     * Parses a fanout event payload and invalidates this instance's entity cache.
     *
     * @return array{event: string, event_id: string, listing_id: int, instance_id: string, origin_instance: string}
     */
    public function processEventPayload(string $rawJson, string $instanceId): array
    {
        $decoded = json_decode($rawJson, true, 512, JSON_THROW_ON_ERROR);

        if (!is_array($decoded) || ($decoded['event'] ?? null) !== 'ListingPromoted') {
            throw new InvalidArgumentException('Unsupported or malformed fanout event payload.');
        }

        $payload = $decoded['payload'] ?? null;
        if (!is_array($payload) || !isset($payload['listing_id'])) {
            throw new InvalidArgumentException('Missing listing_id in fanout event payload.');
        }

        $listingId = (int) $payload['listing_id'];
        $eventId = (string) ($decoded['event_id'] ?? '');
        $originInstance = (string) ($decoded['origin_instance'] ?? 'unknown');

        $this->entityCache->invalidate(EntityCacheService::ENTITY_LISTINGS);

        Log::info('Fanout ListingPromoted event invalidated instance cache', [
            'instance_id' => $instanceId,
            'origin_instance' => $originInstance,
            'event_id' => $eventId,
            'listing_id' => $listingId,
        ]);

        return [
            'event' => 'ListingPromoted',
            'event_id' => $eventId,
            'listing_id' => $listingId,
            'instance_id' => $instanceId,
            'origin_instance' => $originInstance,
        ];
    }
}
