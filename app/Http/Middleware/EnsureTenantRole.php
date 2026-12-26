<?php

namespace App\Http\Middleware;

use App\Models\Owner;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces staff role-based access control and venue module permissions on API endpoints.
 */
class EnsureTenantRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $rawUser = $request->attributes->get('auth_user');
        $user = is_array($rawUser) ? $rawUser : (is_object($rawUser) ? (array) $rawUser : []);

        if (empty($user)) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'UNAUTHORIZED', 'message' => 'Authentication required.'],
            ], 401);
        }

        $currentRole = strtoupper((string) ($user['role'] ?? ''));
        if ($currentRole === 'SUPER_ADMIN') {
            if (!$request->expectsJson() && !$request->is('api/*')) {
                return redirect('/superadmin');
            }
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'FORBIDDEN',
                    'message' => 'Super Admin accounts cannot access tenant restaurant or hotel routes.',
                ],
            ], 403);
        }

        $requireHotelVenue = in_array('HOTEL_VENUE', $roles, true);
        $allowedRoles = array_values(array_filter(
            array_map('strtoupper', $roles),
            fn (string $role): bool => $role !== 'HOTEL_VENUE'
        ));

        if ($requireHotelVenue && !empty($user['id'])) {
            $owner = Owner::find($user['id']);
            if (!$owner || !in_array($owner->business_type, ['HOTEL', 'BOTH'], true)) {
                if (!$request->expectsJson() && !$request->is('api/*')) {
                    return redirect($this->defaultPathForRole($currentRole));
                }
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'HOTEL_ONLY',
                        'message' => 'This module requires a Hotel or Combined Hospitality venue account.',
                    ],
                ], 403);
            }
        }

        $isStaff = !empty($user['isStaff']) || !empty($user['staffId']);
        if ($isStaff) {
            if (empty($allowedRoles) || !in_array($currentRole, $allowedRoles, true)) {
                if (!$request->expectsJson() && !$request->is('api/*')) {
                    return redirect($this->defaultPathForRole($currentRole));
                }
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'FORBIDDEN',
                        'message' => 'Your staff role does not have permission to perform this action.',
                    ],
                ], 403);
            }
        }

        return $next($request);
    }

    private function defaultPathForRole(string $role): string
    {
        return match (strtoupper($role)) {
            'CHEF' => '/dashboard/kds',
            'WAITER' => '/dashboard/orders',
            'CASHIER' => '/dashboard/billing',
            'HOUSEKEEPING' => '/dashboard/hotel/services',
            'FRONT_DESK' => '/dashboard/hotel/rooms',
            'RECEPTIONIST' => '/dashboard/hotel/rooms',
            'DELIVERY_STAFF' => '/dashboard/orders',
            'ACCOUNTANT' => '/dashboard/reports',
            default => '/dashboard',
        };
    }
}
