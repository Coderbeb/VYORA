<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Services\SecurityService;

class JwtAuthMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = null;
        $tokenFromCookie = false;
        $authHeader = $request->header('Authorization');

        if ($authHeader && str_starts_with($authHeader, 'Bearer ')) {
            $token = substr($authHeader, 7);
        } elseif ($request->cookie('token')) {
            $token = $request->cookie('token');
            $tokenFromCookie = true;
        } elseif (session()->has('jwt_token')) {
            $token = session('jwt_token');
            $tokenFromCookie = true;
        }

        if (!$token) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'UNAUTHORIZED', 'message' => 'Unauthorized']
                ], 401);
            }
            return redirect('/auth/login');
        }

        // SEC-03: CSRF defense on cookie-authenticated mutating API requests
        if ($tokenFromCookie && $request->is('api/*') && in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'])) {
            $hasCustomHeader = $request->hasHeader('X-Requested-With') 
                || $request->hasHeader('X-CSRF-TOKEN')
                || $request->header('Sec-Fetch-Site') === 'same-origin';
            
            if (!$hasCustomHeader) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'CSRF_DETECTED', 'message' => 'Cross-origin cookie requests require custom verification headers.']
                ], 403);
            }
        }

        $user = SecurityService::verifyJwtToken($token);
        if (!$user) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'UNAUTHORIZED', 'message' => 'Invalid or expired token']
                ], 401);
            }
            return redirect('/auth/login');
        }

        // SEC-05: Inactive staff / revoked tenant account check (cache scalars only to avoid serialization class issues)
        $tokenVersionClaim = isset($user['tv']) ? (int) $user['tv'] : 1;
        $staffId = $user['staffId'] ?? null;
        if ((!empty($user['isStaff']) || !empty($staffId)) && !empty($staffId)) {
            $staffState = \Illuminate\Support\Facades\Cache::remember(
                "staff_active_status_{$staffId}",
                30,
                function () use ($staffId): array {
                    $s = \App\Models\StaffMember::find($staffId);
                    return $s
                        ? ['exists' => true, 'active' => (bool) $s->is_active, 'owner_id' => (string) $s->owner_id, 'tv' => (int) ($s->token_version ?? 1)]
                        : ['exists' => false, 'active' => false, 'owner_id' => '', 'tv' => 1];
                }
            );
            $currentTv = (int) ($staffState['tv'] ?? 1);
            if (empty($staffState['exists']) || empty($staffState['active']) || (!empty($user['id']) && $staffState['owner_id'] !== (string) $user['id']) || $tokenVersionClaim < $currentTv) {
                if ($request->expectsJson() || $request->is('api/*')) {
                    return response()->json([
                        'success' => false,
                        'error' => ['code' => 'ACCOUNT_DEACTIVATED', 'message' => 'This staff session is no longer active. Please sign in again.']
                    ], 401);
                }
                return redirect('/auth/login');
            }
        }

        // Enforce suspended tenant lockout & owner token_version force-logout immediately
        $roleUpper = strtoupper((string) ($user['role'] ?? ''));
        if ($roleUpper !== 'SUPER_ADMIN' && !empty($user['id'])) {
            $ownerState = \Illuminate\Support\Facades\Cache::remember(
                "owner_account_status_{$user['id']}",
                30,
                function () use ($user): array {
                    $o = \App\Models\Owner::find($user['id']);
                    return $o
                        ? ['exists' => true, 'status' => (string) ($o->subscription_status ?? 'active'), 'tv' => (int) ($o->token_version ?? 1)]
                        : ['exists' => false, 'status' => 'suspended', 'tv' => 1];
                }
            );
            if (empty($ownerState['exists']) || $ownerState['status'] === 'suspended') {
                if ($request->expectsJson() || $request->is('api/*')) {
                    return response()->json([
                        'success' => false,
                        'error' => ['code' => 'ACCOUNT_SUSPENDED', 'message' => 'This venue account is suspended or unavailable.']
                    ], 403);
                }
                return redirect('/auth/login');
            }
            if (empty($staffId) && $tokenVersionClaim < (int) ($ownerState['tv'] ?? 1)) {
                if ($request->expectsJson() || $request->is('api/*')) {
                    return response()->json([
                        'success' => false,
                        'error' => ['code' => 'SESSION_REVOKED', 'message' => 'Your session was signed out. Please log in again.']
                    ], 401);
                }
                return redirect('/auth/login');
            }
        }

        $request->attributes->set('auth_user', (object) $user);

        return $next($request);
    }
}
