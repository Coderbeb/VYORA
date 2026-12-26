<?php

namespace App\Services;

use App\Models\InAppNotification;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    public static function create(
        string $ownerId,
        string $type,
        string $title,
        string $message,
        string $recipientType = 'owner',
        ?string $recipientId = null,
        array $data = [],
        string $priority = 'normal',
        bool $broadcast = true
    ): ?InAppNotification {
        try {
            $notification = InAppNotification::create([
                'owner_id' => $ownerId,
                'recipient_type' => $recipientType,
                'recipient_id' => $recipientId,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'data' => $data,
                'channel' => 'in_app',
                'priority' => $priority,
                'is_read' => false,
            ]);

            if ($broadcast) {
                BroadcastService::emitToRestaurant($ownerId, 'notification:new', [
                    'id' => $notification->id,
                    'type' => $type,
                    'title' => $title,
                    'message' => $message,
                    'priority' => $priority,
                    'data' => $data,
                    'createdAt' => $notification->created_at?->toISOString(),
                ]);
            }

            return $notification;
        } catch (\Throwable $e) {
            Log::warning('NotificationService create failed: ' . $e->getMessage());
            return null;
        }
    }
}
