<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Owner;
use App\Models\PlatformSetting;
use App\Models\StaffMember;
use App\Services\AuditService;
use App\Services\SecurityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class PasswordResetController extends Controller
{
    /**
     * POST /api/auth/forgot-password
     * Sends a standard expiring email password reset link (NO OTP).
     */
    public function forgotPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email|max:255',
        ]);

        $email = strtolower(trim((string) $request->input('email')));

        $owner = Owner::whereRaw('LOWER(email) = ?', [$email])->first();
        $accountType = 'owner';
        $accountId = $owner?->id;
        $displayName = $owner?->owner_name ?: ($owner?->restaurant_name ?: 'Owner');

        if (!$owner) {
            $staff = StaffMember::whereRaw('LOWER(email) = ?', [$email])->where('is_active', true)->first();
            if ($staff) {
                $accountType = 'staff';
                $accountId = $staff->id;
                $displayName = $staff->name;
            }
        }

        // Always return generic success message to prevent email enumeration
        if (!$accountId) {
            return response()->json([
                'success' => true,
                'message' => 'If an account matches that email address, a password reset link has been sent.',
            ]);
        }

        $plainToken = Str::random(64);
        $tokenHash = hash('sha256', $plainToken);

        // Invalidate older unused tokens for this account
        DB::table('owner_password_resets')
            ->where('account_type', $accountType)
            ->where('account_id', $accountId)
            ->whereNull('used_at')
            ->delete();

        DB::table('owner_password_resets')->insert([
            'id' => (string) Str::uuid(),
            'email' => $email,
            'account_type' => $accountType,
            'account_id' => $accountId,
            'token_hash' => $tokenHash,
            'expires_at' => now()->addMinutes(60),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $resetUrl = rtrim($request->getSchemeAndHttpHost(), '/') . "/auth/reset-password/{$plainToken}?email=" . urlencode($email);
        $platformName = (string) PlatformSetting::get('platform_name', 'Vyora');

        try {
            Mail::raw(
                "Hello {$displayName},\n\nWe received a request to reset your {$platformName} password.\n\nClick the link below to set a new password (expires in 60 minutes):\n{$resetUrl}\n\nIf you did not request this, you can safely ignore this email.\n\n— {$platformName} Team",
                function ($msg) use ($email, $platformName) {
                    $msg->to($email)->subject("Reset your {$platformName} password");
                }
            );
        } catch (\Throwable $e) {
            Log::warning('Password reset email dispatch failed (link still generated): ' . $e->getMessage(), [
                'email' => $email,
            ]);
        }

        AuditService::log(
            'auth.password_reset_requested',
            $accountType === 'owner' ? $accountId : null,
            $accountType,
            $accountId,
            null,
            ['email' => $email],
            'Password reset link requested',
            $request
        );

        return response()->json([
            'success' => true,
            'message' => 'If an account matches that email address, a password reset link has been sent.',
        ]);
    }

    /**
     * POST /api/auth/reset-password
     * Verifies reset token, updates password, and bumps token_version to revoke old sessions.
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email|max:255',
            'token' => 'required|string|min:20',
            'password' => 'required|string|min:6|max:128',
        ]);

        $email = strtolower(trim((string) $request->input('email')));
        $tokenHash = hash('sha256', (string) $request->input('token'));

        $record = DB::table('owner_password_resets')
            ->where('email', $email)
            ->where('token_hash', $tokenHash)
            ->whereNull('used_at')
            ->first();

        if (!$record || now()->gt($record->expires_at)) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'INVALID_TOKEN', 'message' => 'This password reset link is invalid or has expired. Please request a new one.'],
            ], 400);
        }

        $newHash = SecurityService::hashPassword((string) $request->input('password'));
        $ownerId = null;

        if ($record->account_type === 'owner') {
            $owner = Owner::find($record->account_id);
            if (!$owner) {
                return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Account not found']], 404);
            }
            $owner->password_hash = $newHash;
            $owner->token_version = ((int) ($owner->token_version ?? 1)) + 1;
            $owner->save();
            Cache::forget("owner_account_status_{$owner->id}");
            $ownerId = $owner->id;
        } else {
            $staff = StaffMember::find($record->account_id);
            if (!$staff) {
                return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Staff account not found']], 404);
            }
            $staff->password_hash = $newHash;
            $staff->token_version = ((int) ($staff->token_version ?? 1)) + 1;
            $staff->save();
            Cache::forget("staff_active_status_{$staff->id}");
            $ownerId = $staff->owner_id;
        }

        DB::table('owner_password_resets')->where('id', $record->id)->update([
            'used_at' => now(),
            'updated_at' => now(),
        ]);

        AuditService::log(
            'auth.password_reset_completed',
            $ownerId,
            $record->account_type,
            $record->account_id,
            null,
            ['revoked_old_sessions' => true],
            'Password reset via email link',
            $request
        );

        return response()->json([
            'success' => true,
            'message' => 'Your password has been reset successfully. You can now sign in with your new password.',
        ]);
    }

    /**
     * POST /api/auth/force-logout
     * Invalidates all active JWT tokens for the current user (or a specified staff member for managers).
     */
    public function forceLogout(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $targetStaffId = $request->input('staffId');

        if ($targetStaffId) {
            if (!empty($user->isStaff) && strtoupper((string) ($user->role ?? '')) !== 'MANAGER') {
                return response()->json(['success' => false, 'error' => ['code' => 'FORBIDDEN', 'message' => 'Only owners or managers can sign out staff devices.']], 403);
            }
            $staff = StaffMember::where('owner_id', $user->id)->where('id', $targetStaffId)->first();
            if (!$staff) {
                return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Staff member not found']], 404);
            }
            $staff->token_version = ((int) ($staff->token_version ?? 1)) + 1;
            $staff->save();
            Cache::forget("staff_active_status_{$staff->id}");

            AuditService::log('auth.staff_force_logout', $user->id, 'staff', $staff->id, null, null, 'Forced logout by owner/manager', $request);

            return response()->json(['success' => true, 'message' => "{$staff->name} has been signed out from all devices."]);
        }

        if (!empty($user->isStaff) && !empty($user->staffId)) {
            $staff = StaffMember::find($user->staffId);
            if ($staff) {
                $staff->token_version = ((int) ($staff->token_version ?? 1)) + 1;
                $staff->save();
                Cache::forget("staff_active_status_{$staff->id}");
            }
        } else {
            $owner = Owner::find($user->id);
            if ($owner) {
                $owner->token_version = ((int) ($owner->token_version ?? 1)) + 1;
                $owner->save();
                Cache::forget("owner_account_status_{$owner->id}");
            }
        }

        AuditService::log('auth.force_logout', $user->id, null, null, null, null, 'Self sign-out from all devices', $request);

        return response()->json(['success' => true, 'message' => 'All active sessions have been revoked.']);
    }
}
