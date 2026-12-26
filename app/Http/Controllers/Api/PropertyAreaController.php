<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Owner;
use App\Models\PropertyArea;
use App\Services\AuditService;
use App\Services\QRService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PropertyAreaController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $owner = Owner::find($user->id);
        if (!$owner) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Property not found']], 404);
        }

        $slug = QRService::ensureOwnerSlug($owner);
        $host = $request->getSchemeAndHttpHost();

        $areas = PropertyArea::where('owner_id', $owner->id)
            ->orderBy('name')
            ->get()
            ->map(function (PropertyArea $area) use ($slug, $host) {
                $url = QRService::buildAreaUrl($slug, $area->area_code, $host);
                $qr = QRService::syncQrCodeRecord($area->owner_id, 'area', $area->id, $area->area_code, $url);
                return [
                    'id' => $area->id,
                    'name' => $area->name,
                    'areaCode' => $area->area_code,
                    'areaType' => $area->area_type,
                    'description' => $area->description,
                    'isActive' => (bool) $area->is_active,
                    'qrUrl' => $url,
                    'qrImageUrl' => QRService::generateSvgDataUri($url),
                    'qrId' => $qr?->id,
                    'totalScans' => (int) ($qr?->total_scans ?? 0),
                ];
            });

        return response()->json(['success' => true, 'data' => $areas]);
    }

    public function store(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'area_code' => 'nullable|string|max:40',
            'area_type' => 'nullable|in:lobby,pool,gym,spa,lounge,other',
            'description' => 'nullable|string|max:500',
        ]);

        $owner = Owner::find($user->id);
        $slug = QRService::ensureOwnerSlug($owner);
        $code = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', $validated['area_code'] ?? '') ?: Str::upper(Str::slug($validated['name'], '')));
        if ($code === '') {
            $code = 'AREA' . strtoupper(Str::random(4));
        }

        if (PropertyArea::where('owner_id', $owner->id)->where('area_code', $code)->exists()) {
            return response()->json(['success' => false, 'error' => ['code' => 'DUPLICATE', 'message' => "Area code '{$code}' already exists."]], 409);
        }

        $area = PropertyArea::create([
            'owner_id' => $owner->id,
            'name' => trim($validated['name']),
            'area_code' => $code,
            'area_type' => $validated['area_type'] ?? 'lobby',
            'description' => $validated['description'] ?? null,
            'is_active' => true,
        ]);

        $url = QRService::buildAreaUrl($slug, $area->area_code, $request->getSchemeAndHttpHost());
        $qr = QRService::syncQrCodeRecord($owner->id, 'area', $area->id, $area->area_code, $url);

        AuditService::log('hotel_area.created', $owner->id, 'property_area', $area->id, null, $area->toArray(), null, $request);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $area->id,
                'name' => $area->name,
                'areaCode' => $area->area_code,
                'areaType' => $area->area_type,
                'qrUrl' => $url,
                'qrImageUrl' => QRService::generateSvgDataUri($url),
                'qrId' => $qr?->id,
            ],
        ], 201);
    }

    public function update(Request $request, string $id)
    {
        $user = $request->attributes->get('auth_user');
        $area = PropertyArea::where('owner_id', $user->id)->where('id', $id)->first();
        if (!$area) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Area not found']], 404);
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:120',
            'area_type' => 'nullable|in:lobby,pool,gym,spa,lounge,other',
            'description' => 'nullable|string|max:500',
            'is_active' => 'sometimes|boolean',
        ]);

        $area->fill($validated);
        $area->save();

        AuditService::log('hotel_area.updated', $user->id, 'property_area', $area->id, null, $validated, null, $request);

        return response()->json(['success' => true, 'data' => $area]);
    }

    public function destroy(Request $request, string $id)
    {
        $user = $request->attributes->get('auth_user');
        $area = PropertyArea::where('owner_id', $user->id)->where('id', $id)->first();
        if (!$area) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Area not found']], 404);
        }

        $area->delete();
        AuditService::log('hotel_area.deleted', $user->id, 'property_area', $area->id, null, null, null, $request);

        return response()->json(['success' => true, 'message' => 'Area removed successfully']);
    }
}
