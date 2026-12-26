<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Order;
use App\Models\Owner;
use App\Models\Room;
use App\Services\AuditService;
use App\Services\SecurityService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EnterpriseController extends Controller
{
    public function advancedReports(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $owner = Owner::find($user->id);
        $days = max(1, min(365, (int) ($request->query('days') ?: 30)));
        $start = Carbon::now()->subDays($days)->startOfDay();

        $orders = Order::where('owner_id', $user->id)->where('created_at', '>=', $start)->get();
        $completed = $orders->where('status', 'completed');
        $cancelled = $orders->where('status', 'cancelled');

        $byChannel = $completed->groupBy(fn ($o) => $o->order_type ?: 'dine_in')->map(fn ($g) => ['count' => $g->count(), 'revenue' => round((float) $g->sum('total_amount'), 2)]);
        $byPayment = $completed->groupBy(fn ($o) => $o->payment_method ?: 'cash')->map(fn ($g) => ['count' => $g->count(), 'revenue' => round((float) $g->sum('total_amount'), 2)]);
        $byHour = $completed->groupBy(fn ($o) => $o->created_at?->format('H') ?? '00')->map(fn ($g) => $g->count())->sortKeys();

        $data = [
            'days' => $days,
            'totalOrders' => $orders->count(),
            'completedOrders' => $completed->count(),
            'cancelledOrders' => $cancelled->count(),
            'cancelledRevenueLost' => round((float) $cancelled->sum('total_amount'), 2),
            'byChannel' => $byChannel,
            'byPayment' => $byPayment,
            'peakHours' => $byHour,
        ];

        // Strictly only add Hotel KPIs for HOTEL / BOTH properties
        if ($owner && in_array($owner->business_type, ['HOTEL', 'BOTH'], true)) {
            $roomsCount = max(1, Room::where('owner_id', $owner->id)->count());
            $bookings = Booking::where('owner_id', $owner->id)->where('created_at', '>=', $start)->get();
            $roomRev = (float) $bookings->sum('room_rate');
            $occupied = Room::where('owner_id', $owner->id)->where('status', 'occupied')->count();
            $data['hotelKpis'] = [
                'occupancyPercent' => round(($occupied / $roomsCount) * 100, 1),
                'adr' => $bookings->count() > 0 ? round($roomRev / $bookings->count(), 2) : 0,
                'revpar' => round($roomRev / ($roomsCount * $days), 2),
                'totalBookings' => $bookings->count(),
            ];
        }

        return response()->json(['success' => true, 'data' => $data]);
    }

    public function exportOrdersCsv(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $orders = Order::where('owner_id', $user->id)->orderBy('created_at', 'desc')->take(2000)->get();

        return response()->streamDownload(function () use ($orders) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Order ID', 'Date', 'Type', 'Table/Room', 'Status', 'Payment Method', 'Payment Status', 'Total']);
            foreach ($orders as $o) {
                fputcsv($out, [
                    $o->id,
                    $o->created_at?->toDateTimeString(),
                    $o->order_type ?: 'dine_in',
                    $o->order_type === 'room_service' ? "Room {$o->room_number}" : ($o->order_type === 'takeaway' ? $o->pickup_token : "Table {$o->table_number}"),
                    $o->status,
                    $o->payment_method,
                    $o->payment_status,
                    $o->total_amount,
                ]);
            }
            fclose($out);
        }, 'vyora-orders-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv']);
    }

    public function listTickets(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $isAdmin = strtoupper((string) ($user->role ?? '')) === 'SUPER_ADMIN';
        $q = DB::table('support_tickets')->orderBy('created_at', 'desc');
        if (!$isAdmin) $q->where('owner_id', $user->id);
        return response()->json(['success' => true, 'data' => $q->get()]);
    }

    public function createTicket(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $v = $request->validate([
            'subject' => 'required|string|max:180',
            'category' => 'nullable|in:billing,technical,qr,general',
            'priority' => 'nullable|in:low,normal,high,urgent',
            'message' => 'required|string|max:2000',
        ]);
        $id = (string) Str::uuid();
        DB::table('support_tickets')->insert([
            'id' => $id, 'owner_id' => $user->id, 'subject' => $v['subject'],
            'category' => $v['category'] ?? 'general', 'priority' => $v['priority'] ?? 'normal',
            'status' => 'open', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('support_ticket_messages')->insert([
            'id' => (string) Str::uuid(), 'ticket_id' => $id, 'sender_type' => 'owner',
            'sender_id' => $user->id, 'message' => $v['message'], 'created_at' => now(), 'updated_at' => now(),
        ]);
        return response()->json(['success' => true, 'data' => ['id' => $id], 'message' => 'Support ticket submitted.'], 201);
    }

    public function replyTicket(Request $request, string $id)
    {
        $user = $request->attributes->get('auth_user');
        $v = $request->validate(['message' => 'required|string|max:2000', 'status' => 'nullable|in:open,in_progress,resolved,closed']);
        $isAdmin = strtoupper((string) ($user->role ?? '')) === 'SUPER_ADMIN';
        $ticket = DB::table('support_tickets')->where('id', $id)->first();
        if (!$ticket || (!$isAdmin && $ticket->owner_id !== $user->id)) {
            return response()->json(['success' => false, 'error' => ['message' => 'Ticket not found']], 404);
        }
        DB::table('support_ticket_messages')->insert([
            'id' => (string) Str::uuid(), 'ticket_id' => $id,
            'sender_type' => $isAdmin ? 'superadmin' : 'owner', 'sender_id' => $user->id,
            'message' => $v['message'], 'created_at' => now(), 'updated_at' => now(),
        ]);
        if (!empty($v['status'])) {
            DB::table('support_tickets')->where('id', $id)->update(['status' => $v['status'], 'updated_at' => now()]);
        }
        return response()->json(['success' => true, 'message' => 'Reply added.']);
    }

    public function impersonateOwner(Request $request, string $ownerId)
    {
        $admin = $request->attributes->get('auth_user');
        $owner = Owner::where('id', $ownerId)->where('role', '!=', 'SUPER_ADMIN')->first();
        if (!$owner) return response()->json(['success' => false, 'error' => ['message' => 'Tenant not found']], 404);

        DB::table('impersonation_logs')->insert([
            'id' => (string) Str::uuid(), 'superadmin_id' => $admin->id, 'target_owner_id' => $owner->id,
            'reason' => $request->input('reason') ?: 'Support troubleshooting',
            'ip_address' => $request->ip(), 'started_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        AuditService::log('superadmin.impersonated', $owner->id, 'owner', $owner->id, null, ['admin' => $admin->username], $request->input('reason'), $request);

        $token = SecurityService::generateJwtToken([
            'id' => $owner->id, 'username' => $owner->username, 'email' => $owner->email,
            'role' => $owner->role, 'businessType' => $owner->business_type,
            'hasConnectedHotel' => $owner->hasConnectedHotel(), 'isStaff' => false,
            'impersonatedBy' => $admin->id, 'tv' => (int) ($owner->token_version ?? 1),
        ]);

        return response()->json(['success' => true, 'data' => ['token' => $token, 'owner' => ['id' => $owner->id, 'restaurantName' => $owner->restaurant_name, 'businessType' => $owner->business_type]]]);
    }

    public function superadminAuditLogs()
    {
        return response()->json(['success' => true, 'data' => AuditLog::orderBy('created_at', 'desc')->take(200)->get()]);
    }

    public function announcements(Request $request)
    {
        $items = DB::table('platform_announcements')->where('is_active', true)->orderBy('created_at', 'desc')->take(20)->get();
        return response()->json(['success' => true, 'data' => $items]);
    }

    public function createAnnouncement(Request $request)
    {
        $v = $request->validate(['title' => 'required|string|max:180', 'body' => 'required|string|max:1000', 'audience' => 'nullable|in:all,hotel,restaurant']);
        $id = (string) Str::uuid();
        DB::table('platform_announcements')->insert([
            'id' => $id, 'title' => $v['title'], 'body' => $v['body'],
            'audience' => $v['audience'] ?? 'all', 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        return response()->json(['success' => true, 'data' => ['id' => $id], 'message' => 'Announcement published.'], 201);
    }
}
