<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Room;
use App\Models\Guest;
use App\Models\Booking;
use App\Services\BroadcastService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class HotelBookingController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $ownerId = $user->id;
        $status = $request->query('status', 'active');

        $query = Booking::where('owner_id', $ownerId)
            ->with(['room.category', 'guest', 'roomOrders.items', 'serviceRequests']);

        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        $bookings = $query->orderBy('created_at', 'desc')->get();

        return response()->json(['success' => true, 'data' => $bookings]);
    }

    public function checkIn(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $ownerId = $user->id;
        $request->validate([
            'room_id' => 'required|uuid',
            'full_name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'id_type' => 'nullable|string|max:100',
            'id_number' => 'nullable|string|max:100',
            'room_rate' => 'required|numeric|min:0',
            'advance_deposit' => 'nullable|numeric|min:0',
            'expected_check_out' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        $txResult = DB::transaction(function () use ($ownerId, $request) {
            $room = Room::where('owner_id', $ownerId)->where('id', $request->room_id)->lockForUpdate()->first();
            if (!$room) {
                return ['error' => ['code' => 'NOT_FOUND', 'message' => 'Room not found'], 'status' => 404];
            }

            if ($room->status === 'occupied') {
                return ['error' => ['code' => 'ROOM_ALREADY_OCCUPIED', 'message' => "Room {$room->room_number} is already occupied!"], 'status' => 400];
            }

            // Find or create Guest
            $guest = null;
            if ($request->phone) {
                $guest = Guest::where('owner_id', $ownerId)->where('phone', $request->phone)->first();
            }
            if (!$guest) {
                $guest = Guest::create([
                    'owner_id' => $ownerId,
                    'full_name' => $request->full_name,
                    'phone' => $request->phone,
                    'email' => $request->email,
                    'id_type' => $request->id_type ?? 'Passport',
                    'id_number' => $request->id_number,
                ]);
            } else {
                $guest->update([
                    'full_name' => $request->full_name,
                    'email' => $request->email ?? $guest->email,
                    'id_type' => $request->id_type ?? $guest->id_type,
                    'id_number' => $request->id_number ?? $guest->id_number,
                ]);
            }

            $booking = Booking::create([
                'owner_id' => $ownerId,
                'room_id' => $room->id,
                'guest_id' => $guest->id,
                'check_in' => Carbon::now(),
                'expected_check_out' => $request->expected_check_out ? Carbon::parse($request->expected_check_out) : Carbon::now()->addDay(),
                'room_rate' => $request->room_rate,
                'advance_deposit' => $request->advance_deposit ?? 0.00,
                'status' => 'active',
                'notes' => $request->notes,
            ]);

            // Mark room as occupied and advance session_version so prior QR tokens invalidate immediately
            $room->status = 'occupied';
            $room->session_version = ($room->session_version ?? 1) + 1;
            $room->touch();
            $room->save();

            return ['room' => $room, 'guest' => $guest, 'booking' => $booking];
        });

        if (isset($txResult['error'])) {
            return response()->json(['success' => false, 'error' => $txResult['error']], $txResult['status']);
        }

        $room = $txResult['room'];
        $guest = $txResult['guest'];
        $booking = $txResult['booking'];

        BroadcastService::emitToRestaurant($ownerId, 'room:status', [
            'roomId' => $room->id,
            'roomNumber' => $room->room_number,
            'status' => 'occupied',
            'guest' => $guest->full_name,
        ]);

        return response()->json([
            'success' => true,
            'data' => $booking->load(['room.category', 'guest']),
            'message' => "Guest checked into Room {$room->room_number} successfully!"
        ], 201);
    }

    public function checkOut(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $ownerId = $user->id;
        $request->validate([
            'booking_id' => 'required|uuid',
        ]);

        $txResult = DB::transaction(function () use ($ownerId, $request) {
            $booking = Booking::where('owner_id', $ownerId)
                ->where('id', $request->booking_id)
                ->lockForUpdate()
                ->with(['room', 'guest', 'roomOrders.items'])
                ->first();

            if (!$booking) {
                return ['error' => ['code' => 'NOT_FOUND', 'message' => 'Booking not found'], 'status' => 404];
            }

            if ($booking->status === 'checked_out' || $booking->status === 'cancelled') {
                return ['error' => ['code' => 'ALREADY_CHECKED_OUT', 'message' => "Booking is already {$booking->status}"], 'status' => 400];
            }

            $booking->check_out = Carbon::now();
            $booking->status = 'checked_out';
            $booking->save();

            // Mark all in-house room orders completed
            foreach ($booking->roomOrders as $order) {
                if ($order->status !== 'completed' && $order->status !== 'cancelled') {
                    $order->status = 'completed';
                    $order->completed_at = Carbon::now();
                    $order->save();
                }
            }

            // Mark room as vacant_dirty (requires housekeeping turnover)
            $autoTask = null;
            if ($booking->room) {
                $booking->room->status = 'vacant_dirty';
                $booking->room->housekeeping_status = 'dirty';
                $booking->room->session_version = ($booking->room->session_version ?? 1) + 1;
                $booking->room->touch(); // invalidates guest QR session token
                $booking->room->save();

                // Auto-create CHECKOUT_CLEANING housekeeping task with default turnover checklist
                $ownerModel = \App\Models\Owner::find($ownerId);
                $autoEnabled = $ownerModel ? (bool) $ownerModel->getSetting('hotel.auto_create_housekeeping_on_checkout', true) : true;
                if ($autoEnabled && \Illuminate\Support\Facades\Schema::hasTable('housekeeping_tasks')) {
                    $autoTask = \App\Models\HousekeepingTask::create([
                        'owner_id' => $ownerId,
                        'room_id' => $booking->room->id,
                        'booking_id' => $booking->id,
                        'task_type' => 'CHECKOUT_CLEANING',
                        'priority' => 'high',
                        'status' => 'pending',
                        'checklist' => [
                            ['task' => 'Change bed linen & pillow covers', 'done' => false],
                            ['task' => 'Sanitize bathroom & restock toiletries', 'done' => false],
                            ['task' => 'Replace towels & water bottles', 'done' => false],
                            ['task' => 'Vacuum / mop floor & wipe surfaces', 'done' => false],
                            ['task' => 'Check AC, TV, minibar & remote', 'done' => false],
                        ],
                        'notes' => 'Auto-created after guest check-out.',
                    ]);
                }
            }

            return ['booking' => $booking, 'autoTask' => $autoTask];
        });

        if (isset($txResult['error'])) {
            return response()->json(['success' => false, 'error' => $txResult['error']], $txResult['status']);
        }

        $booking = $txResult['booking'];
        $roomNumber = $booking->room ? $booking->room->room_number : '-';

        if ($booking->room) {
            BroadcastService::emitToRestaurant($ownerId, 'room:status', [
                'roomId' => $booking->room->id,
                'roomNumber' => $booking->room->room_number,
                'status' => 'vacant_dirty',
            ]);

            BroadcastService::emitToRestaurant($ownerId, 'table:reset', [
                'roomNumber' => $booking->room->room_number,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => "Room {$roomNumber} successfully checked out and marked for housekeeping turnover."
        ]);
    }
}
