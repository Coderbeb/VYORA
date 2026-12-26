<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AuditService
{
    /**
     * Record an immutable audit entry. Never throws so business flows aren't broken by logging issues.
     */
    public static function log(
        string $action,
        ?string $ownerId = null,
        ?string $entityType = null,
        ?string $entityId = null,
        ?array $beforeData = null,
        ?array $afterData = null,
        ?string $reason = null,
        ?Request $request = null,
        mixed $authUser = null
    ): void {
        try {
            $req = $request ?: (app()->bound('request') ? app('request') : null);
            $user = $authUser;
            if (!$user && $req) {
                $user = $req->attributes->get('auth_user');
            }

            $actorType = 'system';
            $actorId = null;
            $actorName = 'System';

            if ($user) {
                $u = is_array($user) ? $user : (array) $user;
                $role = strtoupper((string) ($u['role'] ?? ''));
                if ($role === 'SUPER_ADMIN') {
                    $actorType = 'superadmin';
                    $actorId = $u['id'] ?? null;
                    $actorName = (string) ($u['username'] ?? 'Super Admin');
                } elseif (!empty($u['isStaff']) && !empty($u['staffId'])) {
                    $actorType = 'staff';
                    $actorId = (string) $u['staffId'];
                    $actorName = (string) ($u['staffName'] ?? $u['username'] ?? 'Staff');
                } else {
                    $actorType = 'owner';
                    $actorId = $u['id'] ?? null;
                    $actorName = (string) ($u['ownerName'] ?? $u['username'] ?? 'Owner');
                }
                if (!$ownerId && $actorType !== 'superadmin' && !empty($u['id'])) {
                    $ownerId = (string) $u['id'];
                }
            }

            AuditLog::create([
                'owner_id' => $ownerId,
                'actor_type' => $actorType,
                'actor_id' => $actorId,
                'actor_name' => $actorName,
                'action' => $action,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'before_data' => $beforeData,
                'after_data' => $afterData,
                'reason' => $reason,
                'ip_address' => $req?->ip(),
                'user_agent' => $req ? substr((string) $req->userAgent(), 0, 255) : null,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('AuditService log failed: ' . $e->getMessage(), ['action' => $action]);
        }
    }
}
