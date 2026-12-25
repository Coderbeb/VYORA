<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Booking;
use App\Models\PlatformSetting;
use Carbon\Carbon;

class HotelFolioController extends Controller
{
    public function show(Request $request, $bookingId)
    {
        $user = $request->attributes->get('auth_user');
        $ownerId = $user->id;
        $booking = Booking::where('owner_id', $ownerId)
            ->where('id', $bookingId)
            ->with([
                'owner:id,restaurant_name,logo_url,address,phone,email,upi_id,gstin,fssai_number,tax_rate,cuisine',
                'room.category',
                'guest',
                'roomOrders' => fn ($q) => $q->with(['items', 'owner:id,restaurant_name']),
                'serviceRequests',
            ])
            ->first();

        if (!$booking) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Booking folio not found']], 404);
        }

        $checkIn = Carbon::parse($booking->check_in);
        $checkOut = $booking->check_out ? Carbon::parse($booking->check_out) : Carbon::now();

        // Calculate nights stayed (minimum 1 night)
        $diffHours = $checkIn->diffInHours($checkOut);
        $nights = max(1, (int) ceil($diffHours / 24));
        $roomTotal = $nights * (float) $booking->room_rate;

        // In-house dining orders billed to room folio
        $foodCharges = 0.00;
        $folioFoodOrders = [];
        foreach ($booking->roomOrders as $order) {
            if ($order->billing_type === 'folio' && $order->status !== 'cancelled') {
                $foodCharges += (float) $order->total_amount;
                $folioFoodOrders[] = [
                    'orderId' => $order->id,
                    'createdAt' => $order->created_at->toISOString(),
                    'total' => (float) $order->total_amount,
                    'providerName' => $order->owner ? $order->owner->restaurant_name : ($booking->owner ? $booking->owner->restaurant_name : 'In-House Dining'),
                    'isPartner' => $order->owner_id !== $booking->owner_id,
                    'items' => $order->items->map(fn($i) => [
                        'name' => $i->menu_item_name,
                        'quantity' => $i->quantity,
                        'price' => (float) $i->price,
                        'selectedVariant' => $i->selected_variant,
                        'selectedAddons' => $i->selected_addons,
                        'lineTotal' => (float) $i->price * $i->quantity,
                    ]),
                ];
            }
        }

        $subtotal = $roomTotal + $foodCharges;
        $owner = $booking->owner;
        $taxRate = (float) ($owner?->tax_rate ?? 0);
        $taxAmount = $taxRate > 0 ? round($subtotal * ($taxRate / 100), 2) : 0.00;
        $cgstAmount = $taxRate > 0 ? round($taxAmount / 2, 2) : 0.00;
        $sgstAmount = $taxRate > 0 ? round($taxAmount - $cgstAmount, 2) : 0.00;
        $preRoundGross = $subtotal + $taxAmount;
        $grossTotal = $taxRate > 0 ? round($preRoundGross) : round($preRoundGross, 2);
        $roundOff = round($grossTotal - $preRoundGross, 2);

        $advance = (float) $booking->advance_deposit;
        $balanceDue = max(0, round($grossTotal - $advance, 2));
        $refundDue = max(0, round($advance - $grossTotal, 2));
        $currencySymbol = (string) PlatformSetting::get('currency_symbol', '₹');
        $currencyCode = (string) PlatformSetting::get('currency_code', 'INR');

        // Build clean sequential-style folio invoice number
        $checkInFyStart = $checkIn->month >= 4 ? $checkIn->year : $checkIn->year - 1;
        $fyLabel = sprintf('%02d-%02d', $checkInFyStart % 100, ($checkInFyStart + 1) % 100);
        $invoiceNumber = 'INV/' . $fyLabel . '/' . strtoupper(substr(str_replace('-', '', (string) $booking->id), -6));

        $folioData = [
            'bookingId' => $booking->id,
            'invoiceNumber' => $invoiceNumber,
            'hotelName' => $owner ? $owner->restaurant_name : 'Hotel',
            'hotel' => [
                'name' => $owner?->restaurant_name ?: 'Hotel',
                'logoUrl' => $owner?->logo_url ?: '',
                'address' => $owner?->address ?: '',
                'phone' => $owner?->phone ?: '',
                'email' => $owner?->email ?: '',
                'upiId' => $owner?->upi_id ?: '',
                'gstin' => $owner?->gstin ?: '',
                'fssaiNumber' => $owner?->fssai_number ?: '',
                'taxRate' => $taxRate,
                'cuisine' => $owner?->cuisine ?: 'Hospitality & Accommodations',
                'currencySymbol' => $currencySymbol,
                'currencyCode' => $currencyCode,
            ],
            'status' => $booking->status,
            'guest' => [
                'name' => $booking->guest ? $booking->guest->full_name : 'Guest',
                'phone' => $booking->guest ? $booking->guest->phone : null,
                'email' => $booking->guest ? $booking->guest->email : null,
                'address' => $booking->guest ? ($booking->guest->address ?? null) : null,
                'idType' => $booking->guest ? $booking->guest->id_type : 'ID',
                'idNumber' => $booking->guest ? $booking->guest->id_number : null,
            ],
            'room' => [
                'number' => $booking->room ? $booking->room->room_number : '-',
                'category' => $booking->room && $booking->room->category ? $booking->room->category->name : 'Standard Room',
                'floor' => $booking->room ? $booking->room->floor : 1,
            ],
            'stay' => [
                'checkIn' => $booking->check_in->toISOString(),
                'checkOut' => $booking->check_out ? $booking->check_out->toISOString() : null,
                'nights' => $nights,
                'nightlyRate' => (float) $booking->room_rate,
                'roomTotal' => $roomTotal,
            ],
            'foodOrders' => $folioFoodOrders,
            'foodTotal' => $foodCharges,
            'totals' => [
                'subtotal' => round($subtotal, 2),
                'taxRate' => $taxRate,
                'cgstRate' => round($taxRate / 2, 2),
                'sgstRate' => round($taxRate / 2, 2),
                'cgstAmount' => $cgstAmount,
                'sgstAmount' => $sgstAmount,
                'taxAmount' => $taxAmount,
                'roundOff' => $roundOff,
                'grossTotal' => $grossTotal,
                'advanceDeposit' => $advance,
                'balanceDue' => $balanceDue,
                'refundDue' => $refundDue,
            ],
        ];

        return response()->json(['success' => true, 'data' => $folioData]);
    }
}
