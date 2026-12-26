<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\InAppNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $ownerId = $user->id;
        $unreadOnly = filter_var($request->query('unreadOnly', false), FILTER_VALIDATE_BOOLEAN);
        $limit = max(1, min(100, (int) ($request->query('limit') ?: 40)));

        $query = InAppNotification::where('owner_id', $ownerId)
            ->orderBy('created_at', 'desc');

        if (!empty($user->isStaff) && !empty($user->staffId)) {
            $query->where(function ($q) use ($user) {
                $q->whereNull('recipient_id')
                  ->orWhere('recipient_id', $user->staffId);
            });
        }

        if ($unreadOnly) {
            $query->where('is_read', false);
        }

        $items = $query->take($limit)->get();
        $unreadCount = InAppNotification::where('owner_id', $ownerId)
            ->where('is_read', false)
            ->when(!empty($user->isStaff) && !empty($user->staffId), function ($q) use ($user) {
                $q->where(function ($sub) use ($user) {
                    $sub->whereNull('recipient_id')->orWhere('recipient_id', $user->staffId);
                });
            })
            ->count();

        return response()->json([
            'success' => true,
            'data' => [
                'unreadCount' => $unreadCount,
                'notifications' => $items->map(fn (InAppNotification $n) => [
                    'id' => $n->id,
                    'type' => $n->type,
                    'title' => $n->title,
                    'message' => $n->message,
                    'priority' => $n->priority,
                    'data' => $n->data,
                    'isRead' => (bool) $n->is_read,
                    'readAt' => $n->read_at?->toISOString(),
                    'createdAt' => $n->created_at?->toISOString(),
                ]),
            ],
        ]);
    }

    public function markRead(Request $request, string $id)
    {
        $user = $request->attributes->get('auth_user');
        $notif = InAppNotification::where('owner_id', $user->id)->where('id', $id)->first();
        if (!$notif) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Notification not found']], 404);
        }

        $notif->is_read = true;
        $notif->read_at = now();
        $notif->save();

        return response()->json(['success' => true, 'message' => 'Marked as read']);
    }

    public function markAllRead(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        InAppNotification::where('owner_id', $user->id)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return response()->json(['success' => true, 'message' => 'All notifications marked as read']);
    }
}
