<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $action = trim((string) $request->query('action', ''));
        $limit = max(1, min(200, (int) ($request->query('limit') ?: 60)));

        $query = AuditLog::where('owner_id', $user->id)
            ->orderBy('created_at', 'desc');

        if ($action !== '') {
            $query->where('action', 'like', "%{$action}%");
        }

        $logs = $query->take($limit)->get()->map(fn (AuditLog $log) => [
            'id' => $log->id,
            'actorType' => $log->actor_type,
            'actorName' => $log->actor_name,
            'action' => $log->action,
            'entityType' => $log->entity_type,
            'entityId' => $log->entity_id,
            'beforeData' => $log->before_data,
            'afterData' => $log->after_data,
            'reason' => $log->reason,
            'ipAddress' => $log->ip_address,
            'createdAt' => $log->created_at?->toISOString(),
        ]);

        return response()->json(['success' => true, 'data' => $logs]);
    }
}
