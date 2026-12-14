<?php

return [
    /*
    |--------------------------------------------------------------------------
    | RabbitMQ Connection Configuration
    |--------------------------------------------------------------------------
    |
    | Supports either a full AMQP/AMQPS URL (e.g. CloudAMQP free tier:
    | amqps://user:pass@host/vhost) via RABBITMQ_URL, or individual
    | host/port/user/password/vhost parameters for a local RabbitMQ broker.
    |
    */

    'enabled' => filter_var(
        env('RABBITMQ_ENABLED', env('APP_ENV') !== 'testing'),
        FILTER_VALIDATE_BOOLEAN
    ),

    'url' => env('RABBITMQ_URL'),

    'host' => env('RABBITMQ_HOST', '127.0.0.1'),
    'port' => (int) env('RABBITMQ_PORT', 5672),
    'user' => env('RABBITMQ_USER', 'guest'),
    'password' => env('RABBITMQ_PASSWORD', 'guest'),
    'vhost' => env('RABBITMQ_VHOST', '/'),

    'ssl' => filter_var(env('RABBITMQ_SSL', false), FILTER_VALIDATE_BOOLEAN),
    'connection_timeout' => (float) env('RABBITMQ_CONNECTION_TIMEOUT', 3.0),
    'read_write_timeout' => (float) env('RABBITMQ_READ_WRITE_TIMEOUT', 3.0),

    'queues' => [
        'emails' => env('RABBITMQ_EMAIL_QUEUE', 'omulpotrivit.emails'),
    ],

    'exchanges' => [
        'events_fanout' => env('RABBITMQ_EVENTS_FANOUT_EXCHANGE', 'omulpotrivit.events.fanout'),
    ],

    'instance_id' => env('APP_INSTANCE_ID', gethostname() ?: 'instance-1'),
];
