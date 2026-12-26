<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StaffHrController extends Controller
{
    public function overview(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $attendance = DB::table('staff_attendance')
            ->where('owner_id', $user->id)
            ->orderBy('work_date', 'desc')
            ->take(60)
            ->get();
        $leaves = DB::table('staff_leave_requests')
            ->where('owner_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->take(50)
            ->get();

        return response()->json(['success' => true, 'data' => ['attendance' => $attendance, 'leaves' => $leaves]]);
    }

    public function clockIn(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $staffId = $request->input('staff_id') ?: ($user->staffId ?? null);
        if (!$staffId) return response()->json(['success' => false, 'error' => ['message' => 'staff_id is required']], 422);

        $today = now()->toDateString();
        $existing = DB::table('staff_attendance')->where('owner_id', $user->id)->where('staff_id', $staffId)->where('work_date', $today)->first();
        if ($existing) {
            return response()->json(['success' => true, 'data' => $existing, 'message' => 'Already clocked in today.']);
        }
        $id = (string) Str::uuid();
        DB::table('staff_attendance')->insert([
            'id' => $id, 'owner_id' => $user->id, 'staff_id' => $staffId,
            'work_date' => $today, 'clock_in_at' => now(), 'status' => 'present',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        return response()->json(['success' => true, 'message' => 'Clocked in successfully.'], 201);
    }

    public function clockOut(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $staffId = $request->input('staff_id') ?: ($user->staffId ?? null);
        $today = now()->toDateString();
        DB::table('staff_attendance')
            ->where('owner_id', $user->id)->where('staff_id', $staffId)->where('work_date', $today)
            ->update(['clock_out_at' => now(), 'updated_at' => now()]);
        return response()->json(['success' => true, 'message' => 'Clocked out successfully.']);
    }

    public function requestLeave(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $v = $request->validate([
            'staff_id' => 'required|uuid',
            'leave_type' => 'required|in:casual,sick,personal',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'nullable|string|max:400',
        ]);
        $id = (string) Str::uuid();
        DB::table('staff_leave_requests')->insert(array_merge($v, [
            'id' => $id, 'owner_id' => $user->id, 'status' => 'pending',
            'created_at' => now(), 'updated_at' => now(),
        ]));
        return response()->json(['success' => true, 'data' => ['id' => $id], 'message' => 'Leave request submitted.'], 201);
    }

    public function reviewLeave(Request $request, string $id)
    {
        $user = $request->attributes->get('auth_user');
        $v = $request->validate(['status' => 'required|in:approved,rejected']);
        DB::table('staff_leave_requests')->where('owner_id', $user->id)->where('id', $id)->update([
            'status' => $v['status'],
            'reviewed_by' => $user->staffId ?? $user->id,
            'updated_at' => now(),
        ]);
        return response()->json(['success' => true, 'message' => "Leave request {$v['status']}."]);
    }
}
