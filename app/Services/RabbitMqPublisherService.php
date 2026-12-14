<?php

namespace App\Services;

use App\Commands\SendPromotionConfirmationEmailCommand;
use Illuminate\Support\Facades\Log;
use PhpAmqpLib\Connection\AMQPSSLConnection;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;

class RabbitMqPublisherService
{
    /**
     * Publishes a SendPromotionConfirmationEmailCommand onto the configured RabbitMQ queue.
     * Returns true if the message was published, or false when RabbitMQ publishing is disabled.
     */
    public function publishPromotionConfirmationEmail(SendPromotionConfirmationEmailCommand $command): bool
    {
        $queue = (string) config('rabbitmq.queues.emails', 'omulpotrivit.emails');

        return $this->publishJson($queue, $command->toJson(), [
            'command' => SendPromotionConfirmationEmailCommand::COMMAND_NAME,
            'command_id' => $command->commandId,
            'listing_id' => $command->listingId,
            'recipient_email' => $command->recipientEmail,
        ]);
    }

    /**
     * Publishes a domain event JSON payload to the configured RabbitMQ fanout exchange
     * so every running application instance receives it and invalidates its cache.
     *
     * @param  array<string, mixed>  $eventEnvelope
     */
    public function publishListingPromotedEvent(array $eventEnvelope): bool
    {
        $exchange = (string) config('rabbitmq.exchanges.events_fanout', 'omulpotrivit.events.fanout');
        $jsonBody = json_encode($eventEnvelope, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        return $this->publishFanout($exchange, $jsonBody, [
            'event' => $eventEnvelope['event'] ?? 'ListingPromoted',
            'event_id' => $eventEnvelope['event_id'] ?? null,
            'listing_id' => $eventEnvelope['payload']['listing_id'] ?? null,
            'origin_instance' => $eventEnvelope['origin_instance'] ?? null,
        ]);
    }

    /**
     * Publishes a JSON event message to a durable RabbitMQ fanout exchange.
     *
     * @param  array<string, mixed>  $logContext
     */
    public function publishFanout(string $exchange, string $jsonBody, array $logContext = []): bool
    {
        if (!config('rabbitmq.enabled', false)) {
            Log::info('RabbitMQ fanout publishing skipped (RABBITMQ_ENABLED=false)', array_merge($logContext, [
                'exchange' => $exchange,
            ]));

            return false;
        }

        $connection = $this->createConnection(config('rabbitmq', []));
        $channel = null;

        try {
            $channel = $connection->channel();
            $channel->exchange_declare($exchange, 'fanout', false, true, false);

            $message = new AMQPMessage($jsonBody, [
                'content_type' => 'application/json',
                'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT,
            ]);

            $channel->basic_publish($message, $exchange, '');

            Log::info('Event broadcast to RabbitMQ fanout exchange', array_merge($logContext, [
                'exchange' => $exchange,
            ]));

            return true;
        } finally {
            if ($channel !== null) {
                try {
                    $channel->close();
                } catch (\Throwable) {
                }
            }
            try {
                if ($connection->isConnected()) {
                    $connection->close();
                }
            } catch (\Throwable) {
            }
        }
    }

    /**
     * Publishes a durable JSON message to a RabbitMQ queue.
     *
     * @param  array<string, mixed>  $logContext
     */
    public function publishJson(string $queue, string $jsonBody, array $logContext = []): bool
    {
        if (!config('rabbitmq.enabled', false)) {
            Log::info('RabbitMQ publishing skipped (RABBITMQ_ENABLED=false)', array_merge($logContext, [
                'queue' => $queue,
            ]));

            return false;
        }

        $connection = $this->createConnection(config('rabbitmq', []));
        $channel = null;

        try {
            $channel = $connection->channel();
            $channel->queue_declare($queue, false, true, false, false);

            $message = new AMQPMessage($jsonBody, [
                'content_type' => 'application/json',
                'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT,
            ]);

            $channel->basic_publish($message, '', $queue);

            Log::info('Command published to RabbitMQ queue', array_merge($logContext, [
                'queue' => $queue,
            ]));

            return true;
        } finally {
            if ($channel !== null) {
                try {
                    $channel->close();
                } catch (\Throwable) {
                }
            }
            try {
                if ($connection->isConnected()) {
                    $connection->close();
                }
            } catch (\Throwable) {
            }
        }
    }

    /**
     * Resolves connection parameters from either RABBITMQ_URL or discrete config keys.
     *
     * @param  array<string, mixed>  $config
     * @return array{host: string, port: int, user: string, password: string, vhost: string, ssl: bool, connection_timeout: float, read_write_timeout: float}
     */
    public static function resolveConnectionParams(array $config): array
    {
        $url = trim((string) ($config['url'] ?? ''));

        if ($url !== '') {
            $parts = parse_url($url);
            $scheme = strtolower((string) ($parts['scheme'] ?? 'amqp'));
            $isSsl = $scheme === 'amqps';
            $rawPath = (string) ($parts['path'] ?? '/');
            $vhost = ltrim($rawPath, '/');
            $vhost = $vhost === '' ? '/' : rawurldecode($vhost);

            return [
                'host' => (string) ($parts['host'] ?? '127.0.0.1'),
                'port' => (int) ($parts['port'] ?? ($isSsl ? 5671 : 5672)),
                'user' => rawurldecode((string) ($parts['user'] ?? 'guest')),
                'password' => rawurldecode((string) ($parts['pass'] ?? 'guest')),
                'vhost' => $vhost,
                'ssl' => $isSsl,
                'connection_timeout' => (float) ($config['connection_timeout'] ?? 3.0),
                'read_write_timeout' => (float) ($config['read_write_timeout'] ?? 3.0),
                'heartbeat' => (int) ($config['heartbeat'] ?? 0),
            ];
        }

        return [
            'host' => (string) ($config['host'] ?? '127.0.0.1'),
            'port' => (int) ($config['port'] ?? 5672),
            'user' => (string) ($config['user'] ?? 'guest'),
            'password' => (string) ($config['password'] ?? 'guest'),
            'vhost' => (string) ($config['vhost'] ?? '/'),
            'ssl' => (bool) ($config['ssl'] ?? false),
            'connection_timeout' => (float) ($config['connection_timeout'] ?? 3.0),
            'read_write_timeout' => (float) ($config['read_write_timeout'] ?? 3.0),
            'heartbeat' => (int) ($config['heartbeat'] ?? 0),
        ];
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public function createConnection(array $config): AMQPStreamConnection
    {
        $params = self::resolveConnectionParams($config);

        if ($params['ssl']) {
            return new AMQPSSLConnection(
                $params['host'],
                $params['port'],
                $params['user'],
                $params['password'],
                $params['vhost'],
                [
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                ],
                [
                    'connection_timeout' => $params['connection_timeout'],
                    'read_write_timeout' => $params['read_write_timeout'],
                    'heartbeat' => $params['heartbeat'],
                ]
            );
        }

        return new AMQPStreamConnection(
            $params['host'],
            $params['port'],
            $params['user'],
            $params['password'],
            $params['vhost'],
            false,
            'AMQPLAIN',
            null,
            'en_US',
            $params['connection_timeout'],
            $params['read_write_timeout'],
            null,
            false,
            $params['heartbeat']
        );
    }
}
