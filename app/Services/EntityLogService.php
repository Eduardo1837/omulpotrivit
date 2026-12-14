<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class EntityLogService
{
    public const CHANNEL = 'entities';

    public const ENTITY_LISTING = 'listing';
    public const ENTITY_CATEGORY = 'category';
    public const ENTITY_PROMOTION_PLAN = 'promotion_plan';
    public const ENTITY_REVIEW = 'review';
    public const ENTITY_USER = 'user';

    protected const SENSITIVE_SUBSTRINGS = [
        'password',
        'token',
        'secret',
        'api_key',
        'authorization',
    ];

    /**
     * Log a standard (info) operation performed on an entity.
     */
    public function info(
        string $entity,
        string $action,
        int|string|null $entityId = null,
        array $details = [],
        ?int $actorId = null
    ): void {
        $this->log('info', $entity, $action, $entityId, $details, $actorId);
    }

    /**
     * Log a warning operation (e.g. blocked quota, unauthorized attempt, permanent delete).
     */
    public function warning(
        string $entity,
        string $action,
        int|string|null $entityId = null,
        array $details = [],
        ?int $actorId = null
    ): void {
        $this->log('warning', $entity, $action, $entityId, $details, $actorId);
    }

    /**
     * Log an error occurring during an entity operation.
     */
    public function error(
        string $entity,
        string $action,
        int|string|null $entityId = null,
        array $details = [],
        ?int $actorId = null
    ): void {
        $this->log('error', $entity, $action, $entityId, $details, $actorId);
    }

    /**
     * Write a standardized, sanitized entity operation entry to the dedicated entities channel.
     */
    public function log(
        string $level,
        string $entity,
        string $action,
        int|string|null $entityId = null,
        array $details = [],
        ?int $actorId = null
    ): void {
        $normalizedLevel = in_array($level, ['debug', 'info', 'notice', 'warning', 'error', 'critical'], true)
            ? $level
            : 'info';

        $request = app()->bound('request') ? request() : null;
        $authUser = $request?->user() ?? auth()->user() ?? auth('sanctum')->user();
        $resolvedActorId = $actorId ?? $authUser?->id;
        $actorRole = ($authUser !== null && $resolvedActorId === $authUser->id)
            ? ($authUser->role ?? 'user')
            : ($resolvedActorId !== null ? null : 'guest');

        $payload = [
            'entity' => $entity,
            'action' => $action,
            'entity_id' => $entityId,
            'actor_id' => $resolvedActorId,
            'actor_role' => $actorRole,
            'ip' => $request?->ip(),
            'method' => $request?->method(),
            'path' => $request?->path(),
            'details' => $this->sanitize($details),
        ];

        $channel = Log::channel(self::CHANNEL);
        if ($channel !== null) {
            $channel->{$normalizedLevel}("[{$entity}.{$action}]", $payload);
        }
    }

    /**
     * Recursively mask sensitive keys so credentials or tokens never leak into logs.
     */
    public function sanitize(array $data): array
    {
        $sanitized = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && $this->isSensitiveKey($key)) {
                $sanitized[$key] = '[REDACTED]';
                continue;
            }

            if (is_array($value)) {
                $sanitized[$key] = $this->sanitize($value);
                continue;
            }

            $sanitized[$key] = $value;
        }

        return $sanitized;
    }

    protected function isSensitiveKey(string $key): bool
    {
        $lower = strtolower($key);
        foreach (self::SENSITIVE_SUBSTRINGS as $needle) {
            if (str_contains($lower, $needle)) {
                return true;
            }
        }

        return false;
    }
}
