<?php

declare(strict_types=1);

/**
 * Omul Potrivit — Standalone RabbitMQ Email Worker
 *
 * Separate CLI application that consumes SendPromotionConfirmationEmail commands
 * from RabbitMQ without booting the Laravel HTTP runtime.
 *
 * Usage:
 *   php worker/email-worker.php
 *   composer run worker
 */

$projectRoot = dirname(__DIR__);
require $projectRoot . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
require __DIR__ . DIRECTORY_SEPARATOR . 'PromotionEmailProcessor.php';

use App\Services\RabbitMqPublisherService;
use Dotenv\Dotenv;
use PhpAmqpLib\Exception\AMQPTimeoutException;
use PhpAmqpLib\Message\AMQPMessage;
use Worker\PromotionEmailProcessor;

if (file_exists($projectRoot . DIRECTORY_SEPARATOR . '.env')) {
    Dotenv::createImmutable($projectRoot)->safeLoad();
}

$env = static function (string $key, mixed $default = null): mixed {
    if (array_key_exists($key, $_ENV)) {
        return $_ENV[$key];
    }
    $value = getenv($key);

    return $value === false ? $default : $value;
};

$rabbitConfig = [
    'url' => (string) $env('RABBITMQ_URL', ''),
    'host' => (string) $env('RABBITMQ_HOST', '127.0.0.1'),
    'port' => (int) $env('RABBITMQ_PORT', 5672),
    'user' => (string) $env('RABBITMQ_USER', 'guest'),
    'password' => (string) $env('RABBITMQ_PASSWORD', 'guest'),
    'vhost' => (string) $env('RABBITMQ_VHOST', '/'),
    'ssl' => filter_var($env('RABBITMQ_SSL', false), FILTER_VALIDATE_BOOLEAN),
    'connection_timeout' => (float) $env('RABBITMQ_CONNECTION_TIMEOUT', 5.0),
    'read_write_timeout' => 130.0,
    'heartbeat' => 60,
];

$queue = (string) $env('RABBITMQ_EMAIL_QUEUE', 'omulpotrivit.emails');

$mailer = strtolower((string) $env('MAIL_MAILER', 'log'));
$smtpDsn = null;
if ($mailer === 'smtp') {
    $mailUrl = trim((string) $env('MAIL_URL', ''));
    if ($mailUrl !== '') {
        $smtpDsn = $mailUrl;
    } else {
        $scheme = (string) $env('MAIL_SCHEME', 'smtp');
        $host = (string) $env('MAIL_HOST', '127.0.0.1');
        $port = (string) $env('MAIL_PORT', '2525');
        $user = (string) $env('MAIL_USERNAME', '');
        $pass = (string) $env('MAIL_PASSWORD', '');
        $auth = ($user !== '' && $user !== 'null')
            ? rawurlencode($user) . ':' . rawurlencode($pass) . '@'
            : '';
        $smtpDsn = "{$scheme}://{$auth}{$host}:{$port}";
    }
}

$processor = new PromotionEmailProcessor(
    mailer: $mailer,
    fromAddress: (string) $env('MAIL_FROM_ADDRESS', 'hello@example.com'),
    fromName: (string) $env('MAIL_FROM_NAME', 'Omul Potrivit'),
    logFilePath: $projectRoot . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . 'worker-emails.log',
    smtpDsn: $smtpDsn,
);

$resolved = RabbitMqPublisherService::resolveConnectionParams($rabbitConfig);
$protocol = $resolved['ssl'] ? 'amqps' : 'amqp';

fwrite(STDOUT, sprintf(
    "[Worker] Connecting to %s://%s:%d (vhost: %s), queue: %s ...\n",
    $protocol,
    $resolved['host'],
    $resolved['port'],
    $resolved['vhost'],
    $queue
));

$publisher = new RabbitMqPublisherService();

try {
    $connection = $publisher->createConnection($rabbitConfig);
} catch (Throwable $e) {
    fwrite(STDERR, "[Worker][ERROR] Could not connect to RabbitMQ: {$e->getMessage()}\n");
    fwrite(STDERR, "[Worker][HINT] Configure RABBITMQ_URL (e.g. CloudAMQP amqps://...) or start a local RabbitMQ broker.\n");
    exit(1);
}

$channel = $connection->channel();
$channel->queue_declare($queue, false, true, false, false);
$channel->basic_qos(0, 1, false);

fwrite(STDOUT, "[Worker] Connected! Waiting for commands on queue '{$queue}'. Press Ctrl+C to exit.\n");

$callback = static function (AMQPMessage $message) use ($processor): void {
    $deliveryTag = $message->delivery_info['delivery_tag'];
    $msgChannel = $message->delivery_info['channel'];

    try {
        $result = $processor->process($message->getBody());
        $msgChannel->basic_ack($deliveryTag);

        fwrite(STDOUT, sprintf(
            "[Worker][OK] Processed %s -> to=%s via=%s subject=\"%s\"\n",
            $result['command_id'],
            $result['to'],
            $result['transport'],
            $result['subject']
        ));
    } catch (InvalidArgumentException|JsonException $e) {
        // Poison message: discard without requeuing
        $msgChannel->basic_nack($deliveryTag, false, false);
        fwrite(STDERR, "[Worker][REJECT] Invalid command payload discarded: {$e->getMessage()}\n");
    } catch (Throwable $e) {
        // Transient delivery error: requeue for retry
        $msgChannel->basic_nack($deliveryTag, false, true);
        fwrite(STDERR, "[Worker][RETRY] Processing failed, requeued: {$e->getMessage()}\n");
    }
};

$channel->basic_consume($queue, '', false, false, false, false, $callback);

try {
    while (count($channel->callbacks) > 0) {
        try {
            $channel->wait(null, false, 30);
        } catch (AMQPTimeoutException) {
            // Idle poll interval elapsed; check heartbeat and continue waiting for messages.
            $connection->getIO()->check_heartbeat();
        }
    }
} catch (Throwable $e) {
    fwrite(STDERR, "[Worker][STOP] Worker loop terminated: {$e->getMessage()}\n");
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
