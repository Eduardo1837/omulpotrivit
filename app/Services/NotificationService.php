<?php

namespace App\Services;

use App\Accessors\AppNotificationAccessor;
use App\Events\NotificationCreated;
use App\Models\AppNotification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    public function __construct(
        protected AppNotificationAccessor $notificationAccessor,
    ) {}

    /**
     * Returnează toate notificările utilizatorului.
     */
    public function getUserNotifications(int|string $userId): Collection
    {
        return $this->notificationAccessor->getByUserId($userId);
    }

    /**
     * Returnează numărul total de notificări necitite ale utilizatorului.
     */
    public function countUnread(int|string $userId): int
    {
        return $this->notificationAccessor->countUnreadByUserId($userId);
    }

    /**
     * Creează o notificare și o transmite în timp real fără a bloca fluxul dacă broadcaster-ul este indisponibil.
     */
    public function createNotification(int|string $userId, string $kind, string $message): AppNotification
    {
        $notification = $this->notificationAccessor->create([
            'user_id' => $userId,
            'kind' => $kind,
            'message' => $message,
            'isRead' => false,
        ]);

        try {
            NotificationCreated::dispatch($notification);
        } catch (\Throwable $e) {
            Log::warning('Notification broadcast failed', [
                'notification_id' => $notification->id,
                'user_id' => $userId,
                'error' => $e->getMessage(),
            ]);
        }

        return $notification;
    }

    /**
     * Marchează o notificare ca citită pentru utilizatorul autentificat.
     */
    public function markAsRead(int|string $id, int|string $userId): bool
    {
        $updated = $this->notificationAccessor->markAsRead($id, $userId);

        if ($updated) {
            Log::info('Notification marked as read', [
                'notification_id' => $id,
                'user_id' => $userId,
            ]);
        }

        return $updated;
    }

    /**
     * Marchează toate notificările utilizatorului ca citite.
     */
    public function markAllAsRead(int|string $userId): int
    {
        $count = $this->notificationAccessor->markAllAsRead($userId);

        if ($count > 0) {
            Log::info('All notifications marked as read', [
                'user_id' => $userId,
                'updated_count' => $count,
            ]);
        }

        return $count;
    }

    /**
     * Șterge toate notificările utilizatorului autentificat.
     */
    public function deleteAllForUser(int|string $userId): int
    {
        $count = $this->notificationAccessor->deleteAllByUserId($userId);

        if ($count > 0) {
            Log::info('All notifications deleted by user', [
                'user_id' => $userId,
                'deleted_count' => $count,
            ]);
        }

        return $count;
    }
}
