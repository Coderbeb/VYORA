<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Owner;
use App\Models\StaffMember;
use App\Services\SecurityService;

class StaffController extends Controller
{
    private function allowedRolesForBusinessType(?string $businessType): array
    {
        return match (strtoupper((string) $businessType)) {
            'HOTEL' => ['FRONT_DESK', 'RECEPTIONIST', 'HOUSEKEEPING', 'ACCOUNTANT', 'MANAGER'],
            'RESTAURANT' => ['CHEF', 'WAITER', 'CASHIER', 'DELIVERY_STAFF', 'ACCOUNTANT', 'MANAGER'],
            default => ['FRONT_DESK', 'RECEPTIONIST', 'HOUSEKEEPING', 'CHEF', 'WAITER', 'CASHIER', 'DELIVERY_STAFF', 'ACCOUNTANT', 'MANAGER'],
        };
    }

    public function index(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $staff = StaffMember::where('owner_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();

        $pinCounts = $staff->filter(fn ($s) => $s->is_active && !empty($s->pin))
            ->countBy(fn ($s) => (string) $s->pin);

        $staff->each(function ($s) use ($pinCounts) {
            $s->setAttribute('is_pin_shared', !empty($s->pin) && ($pinCounts->get((string) $s->pin, 0) > 1));
        });

        return response()->json([
            'success' => true,
            'data' => $staff
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $owner = Owner::find($user->id);
        $allowedRoles = $this->allowedRolesForBusinessType($owner?->business_type ?? ($user->businessType ?? 'BOTH'));

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:100',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'password' => 'nullable|string|min:4',
            'pin' => 'nullable|string|max:10',
            'role' => 'required|in:FRONT_DESK,RECEPTIONIST,HOUSEKEEPING,CHEF,WAITER,CASHIER,DELIVERY_STAFF,ACCOUNTANT,MANAGER',
            'department' => 'nullable|string|max:60',
            'emergency_contact' => 'nullable|string|max:150',
            'assigned_areas' => 'nullable|array',
            'permissions_override' => 'nullable|array',
            'joined_date' => 'nullable|date',
        ]);

        if (!in_array($validated['role'], $allowedRoles, true)) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'ROLE_NOT_ALLOWED_FOR_VENUE',
                    'message' => "Role {$validated['role']} is not applicable for a {$owner?->business_type} venue.",
                ]
            ], 422);
        }

        $existing = StaffMember::where('owner_id', $user->id)
            ->where('username', strtolower(trim($validated['username'])))
            ->first();

        if ($existing) {
            return response()->json([
                'success' => false,
                'error' => ['message' => 'A staff member with this username already exists in your venue.']
            ], 422);
        }

        $passwordHash = !empty($validated['password'])
            ? SecurityService::hashPassword($validated['password'])
            : SecurityService::hashPassword($validated['pin'] ?? '1234');

        $staff = StaffMember::create([
            'owner_id' => $user->id,
            'name' => $validated['name'],
            'username' => strtolower(trim($validated['username'])),
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'password_hash' => $passwordHash,
            'pin' => $validated['pin'] ?? null,
            'role' => $validated['role'],
            'is_active' => true,
            'department' => $validated['department'] ?? null,
            'emergency_contact' => $validated['emergency_contact'] ?? null,
            'assigned_areas' => $validated['assigned_areas'] ?? null,
            'permissions_override' => $validated['permissions_override'] ?? null,
            'joined_date' => $validated['joined_date'] ?? now()->toDateString(),
            'created_by' => $user->staffId ?? $user->id,
            'token_version' => 1,
        ]);

        \App\Services\AuditService::log('staff.created', $user->id, 'staff', $staff->id, null, [
            'name' => $staff->name,
            'username' => $staff->username,
            'role' => $staff->role,
        ], null, $request);

        return response()->json([
            'success' => true,
            'data' => $staff
        ], 201);
    }

    public function update(Request $request, string $id)
    {
        $user = $request->attributes->get('auth_user');
        $staff = StaffMember::where('owner_id', $user->id)->where('id', $id)->first();

        if (!$staff) {
            return response()->json(['success' => false, 'error' => ['message' => 'Staff member not found']], 404);
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'username' => 'sometimes|required|string|max:100',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'password' => 'nullable|string|min:4',
            'pin' => 'nullable|string|max:10',
            'role' => 'sometimes|required|in:FRONT_DESK,RECEPTIONIST,HOUSEKEEPING,CHEF,WAITER,CASHIER,DELIVERY_STAFF,ACCOUNTANT,MANAGER',
            'is_active' => 'sometimes|boolean',
            'department' => 'nullable|string|max:60',
            'emergency_contact' => 'nullable|string|max:150',
            'assigned_areas' => 'nullable|array',
            'permissions_override' => 'nullable|array',
        ]);

        if (isset($validated['name'])) $staff->name = trim($validated['name']);
        if (array_key_exists('username', $validated)) {
            $nextUsername = strtolower(trim((string) $validated['username']));
            if ($nextUsername !== '' && $nextUsername !== $staff->username) {
                $dup = StaffMember::where('owner_id', $user->id)
                    ->where('username', $nextUsername)
                    ->where('id', '!=', $staff->id)
                    ->exists();
                if ($dup) {
                    return response()->json([
                        'success' => false,
                        'error' => ['code' => 'DUPLICATE', 'message' => 'A staff member with this username already exists in your venue.']
                    ], 422);
                }
                $staff->username = $nextUsername;
            }
        }
        if (array_key_exists('email', $validated)) $staff->email = $validated['email'] ?: null;
        if (array_key_exists('phone', $validated)) $staff->phone = $validated['phone'] ?: null;
        if (isset($validated['role'])) {
            $owner = Owner::find($user->id);
            $allowedRoles = $this->allowedRolesForBusinessType($owner?->business_type ?? ($user->businessType ?? 'BOTH'));
            if (!in_array($validated['role'], $allowedRoles, true)) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'ROLE_NOT_ALLOWED_FOR_VENUE',
                        'message' => "Role {$validated['role']} is not applicable for a {$owner?->business_type} venue.",
                    ]
                ], 422);
            }
            $staff->role = $validated['role'];
        }
        if (isset($validated['is_active'])) $staff->is_active = (bool) $validated['is_active'];
        if (array_key_exists('pin', $validated)) $staff->pin = $validated['pin'] !== null && trim((string) $validated['pin']) !== '' ? trim((string) $validated['pin']) : null;
        if (array_key_exists('department', $validated)) $staff->department = $validated['department'];
        if (array_key_exists('emergency_contact', $validated)) $staff->emergency_contact = $validated['emergency_contact'];
        if (array_key_exists('assigned_areas', $validated)) $staff->assigned_areas = $validated['assigned_areas'];
        if (array_key_exists('permissions_override', $validated)) $staff->permissions_override = $validated['permissions_override'];

        if (!empty($validated['password'])) {
            $staff->password_hash = SecurityService::hashPassword($validated['password']);
            $staff->token_version = ((int) ($staff->token_version ?? 1)) + 1;
        }

        $staff->save();
        \Illuminate\Support\Facades\Cache::forget("staff_active_status_{$staff->id}");
        \App\Services\AuditService::log('staff.updated', $user->id, 'staff', $staff->id, null, [
            'role' => $staff->role,
            'is_active' => $staff->is_active,
        ], null, $request);

        return response()->json([
            'success' => true,
            'data' => $staff
        ]);
    }

    public function destroy(Request $request, string $id)
    {
        $user = $request->attributes->get('auth_user');
        $staff = StaffMember::where('owner_id', $user->id)->where('id', $id)->first();

        if (!$staff) {
            return response()->json(['success' => false, 'error' => ['message' => 'Staff member not found']], 404);
        }

        $staffId = $staff->id;
        $staff->delete();
        \Illuminate\Support\Facades\Cache::forget("staff_active_status_{$staffId}");

        return response()->json([
            'success' => true,
            'message' => 'Staff member removed successfully'
        ]);
    }
}
