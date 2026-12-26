<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Table;
use App\Models\TableReservation;
use App\Models\TableWaitlist;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $date = $request->query('date');
        $query = TableReservation::where('owner_id', $user->id)
            ->with('table:id,table_number,label,zone,seating_capacity')
            ->orderBy('reservation_date', 'asc')
            ->orderBy('time_slot', 'asc');
        if ($date) $query->whereDate('reservation_date', $date);

        $waitlist = TableWaitlist::where('owner_id', $user->id)
            ->whereIn('status', ['waiting', 'notified'])
            ->orderBy('created_at', 'asc')
            ->get();

        return response()->json(['success' => true, 'data' => ['reservations' => $query->get(), 'waitlist' => $waitlist]]);
    }

    public function store(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $validated = $request->validate([
            'guest_name' => 'required|string|max:150',
            'guest_phone' => 'required|string|max:50',
            'guest_email' => 'nullable|email|max:255',
            'party_size' => 'required|integer|min:1|max:50',
            'reservation_date' => 'required|date',
            'time_slot' => 'required|string|max:20',
            'table_id' => 'nullable|uuid',
            'table_preference' => 'nullable|string|max:60',
            'occasion' => 'nullable|string|max:60',
            'special_requests' => 'nullable|string|max:500',
        ]);

        // Conflict detection if specific table chosen
        if (!empty($validated['table_id'])) {
            $conflict = TableReservation::where('owner_id', $user->id)
                ->where('table_id', $validated['table_id'])
                ->whereDate('reservation_date', $validated['reservation_date'])
                ->where('time_slot', $validated['time_slot'])
                ->whereIn('status', ['pending', 'confirmed', 'seated'])
                ->exists();
            if ($conflict) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'TABLE_CONFLICT', 'message' => 'That table is already reserved at the selected date and time slot.'],
                ], 409);
            }
        }

        $res = TableReservation::create(array_merge($validated, [
            'owner_id' => $user->id,
            'status' => 'confirmed',
            'source' => 'phone',
        ]));

        return response()->json(['success' => true, 'data' => $res->load('table'), 'message' => 'Reservation confirmed.'], 201);
    }

    public function updateStatus(Request $request, string $id)
    {
        $user = $request->attributes->get('auth_user');
        $validated = $request->validate(['status' => 'required|in:pending,confirmed,seated,completed,cancelled,no_show']);
        $res = TableReservation::where('owner_id', $user->id)->find($id);
        if (!$res) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Reservation not found']], 404);
        }
        $res->status = $validated['status'];
        $res->save();
        if ($validated['status'] === 'seated' && $res->table_id) {
            Table::where('id', $res->table_id)->update(['status' => 'occupied']);
        }
        return response()->json(['success' => true, 'data' => $res, 'message' => 'Reservation updated.']);
    }

    public function storeWaitlist(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $validated = $request->validate([
            'guest_name' => 'required|string|max:150',
            'guest_phone' => 'nullable|string|max:50',
            'party_size' => 'required|integer|min:1|max:50',
            'estimated_wait_minutes' => 'nullable|integer|min:5|max:240',
            'notes' => 'nullable|string|max:300',
        ]);
        $entry = TableWaitlist::create(array_merge($validated, ['owner_id' => $user->id, 'status' => 'waiting']));
        return response()->json(['success' => true, 'data' => $entry, 'message' => 'Guest added to waitlist.'], 201);
    }

    public function updateWaitlist(Request $request, string $id)
    {
        $user = $request->attributes->get('auth_user');
        $validated = $request->validate(['status' => 'required|in:waiting,notified,seated,cancelled']);
        $entry = TableWaitlist::where('owner_id', $user->id)->find($id);
        if (!$entry) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Waitlist entry not found']], 404);
        }
        $entry->status = $validated['status'];
        $entry->save();
        return response()->json(['success' => true, 'data' => $entry]);
    }
}
