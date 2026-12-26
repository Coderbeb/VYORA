<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Owner;
use App\Models\PropertyArea;
use App\Models\QrCode;
use App\Models\Room;
use App\Models\Table;
use App\Services\AuditService;
use App\Services\QRService;
use Illuminate\Http\Request;

class QrCodeController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $owner = Owner::find($user->id);
        if (!$owner) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Venue not found']], 404);
        }

        $host = $request->getSchemeAndHttpHost();
        $slug = QRService::ensureOwnerSlug($owner);

        // Lazily ensure rows exist without touching legacy tables/rooms updated_at
        foreach (Table::where('owner_id', $owner->id)->get() as $table) {
            QRService::syncQrCodeRecord(
                $owner->id,
                'table',
                $table->id,
                (string) $table->table_number,
                $table->qr_code_data ?: QRService::buildTableUrl($owner->id, (int) $table->table_number, $host)
            );
        }

        if (in_array($owner->business_type, ['HOTEL', 'BOTH'], true)) {
            foreach (Room::where('owner_id', $owner->id)->get() as $room) {
                QRService::syncQrCodeRecord(
                    $owner->id,
                    'room',
                    $room->id,
                    (string) $room->room_number,
                    $room->qr_code_data ?: QRService::buildRoomUrl($owner->id, (string) $room->room_number, $host)
                );
            }
            foreach (PropertyArea::where('owner_id', $owner->id)->get() as $area) {
                QRService::syncQrCodeRecord(
                    $owner->id,
                    'area',
                    $area->id,
                    $area->area_code,
                    QRService::buildAreaUrl($slug, $area->area_code, $host)
                );
            }
        }

        $codes = QrCode::where('owner_id', $owner->id)
            ->orderBy('type')
            ->orderBy('created_at')
            ->get()
            ->map(function (QrCode $qr) use ($slug, $host) {
                $slugUrl = match ($qr->type) {
                    'table' => QRService::buildSlugTableUrl($slug, (string) $qr->short_code, $host),
                    'room' => QRService::buildSlugRoomUrl($slug, (string) $qr->short_code, $host),
                    default => $qr->qr_url,
                };
                return [
                    'id' => $qr->id,
                    'type' => $qr->type,
                    'linkedEntityId' => $qr->linked_entity_id,
                    'shortCode' => $qr->short_code,
                    'qrUrl' => $qr->qr_url,
                    'slugUrl' => $slugUrl,
                    'isActive' => (bool) $qr->is_active,
                    'totalScans' => (int) $qr->total_scans,
                    'lastScannedAt' => $qr->last_scanned_at?->toISOString(),
                    'regeneratedCount' => (int) $qr->regenerated_count,
                    'version' => (int) $qr->version,
                ];
            });

        return response()->json(['success' => true, 'data' => $codes]);
    }

    public function toggle(Request $request, string $id)
    {
        $user = $request->attributes->get('auth_user');
        $qr = QrCode::where('owner_id', $user->id)->where('id', $id)->first();
        if (!$qr) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'QR code not found']], 404);
        }

        $before = ['is_active' => $qr->is_active];
        $qr->is_active = $request->has('isActive') ? (bool) $request->input('isActive') : !$qr->is_active;
        $qr->save();

        AuditService::log('qr.toggled', $user->id, 'qr_code', $qr->id, $before, ['is_active' => $qr->is_active], null, $request);

        return response()->json([
            'success' => true,
            'data' => ['id' => $qr->id, 'isActive' => (bool) $qr->is_active],
            'message' => $qr->is_active ? 'QR code activated.' : 'QR code deactivated.',
        ]);
    }

    /**
     * Explicit opt-in QR regeneration: bumps version so old compromised QR stops working.
     */
    public function regenerate(Request $request, string $id)
    {
        $user = $request->attributes->get('auth_user');
        $qr = QrCode::where('owner_id', $user->id)->where('id', $id)->first();
        if (!$qr) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'QR code not found']], 404);
        }

        $host = $request->getSchemeAndHttpHost();
        $oldVersion = (int) $qr->version;
        $newVersion = $oldVersion + 1;
        $qr->version = $newVersion;
        $qr->regenerated_count = ((int) $qr->regenerated_count) + 1;

        if ($qr->type === 'table') {
            $table = Table::where('owner_id', $user->id)->where('id', $qr->linked_entity_id)->first();
            if ($table) {
                $newUrl = QRService::buildTableUrl($user->id, (int) $table->table_number, $host, $newVersion);
                $qr->qr_url = $newUrl;
                $table->qr_code_data = $newUrl;
                $table->qr_code_image_url = QRService::generateSvgDataUri($newUrl);
                $table->session_version = ((int) ($table->session_version ?? 1)) + 1;
                $table->save();
            }
        } elseif ($qr->type === 'room') {
            $room = Room::where('owner_id', $user->id)->where('id', $qr->linked_entity_id)->first();
            if ($room) {
                $newUrl = QRService::buildRoomUrl($user->id, (string) $room->room_number, $host, $newVersion);
                $qr->qr_url = $newUrl;
                $room->qr_code_data = $newUrl;
                $room->qr_code_image_url = QRService::generateSvgDataUri($newUrl);
                $room->session_version = ((int) ($room->session_version ?? 1)) + 1;
                $room->save();
            }
        }

        $qr->save();

        AuditService::log(
            'qr.regenerated',
            $user->id,
            'qr_code',
            $qr->id,
            ['version' => $oldVersion],
            ['version' => $newVersion, 'short_code' => $qr->short_code],
            $request->input('reason') ?: 'Manually regenerated by owner/manager',
            $request
        );

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $qr->id,
                'qrUrl' => $qr->qr_url,
                'version' => (int) $qr->version,
                'regeneratedCount' => (int) $qr->regenerated_count,
            ],
            'message' => 'QR code regenerated. The previous QR code is now invalid.',
        ]);
    }
}
