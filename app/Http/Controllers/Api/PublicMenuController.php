<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Owner;
use App\Models\Table;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Services\SecurityService;

class PublicMenuController extends Controller
{
    public function index(Request $request)
    {
        $ownerId = $request->query('ownerId');
        $tableNumber = (int) $request->query('tableNumber');
        $code = $request->query('code');
        $sessionToken = $request->query('sessionToken');

        if (!$ownerId || !$tableNumber) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'MISSING_FIELDS', 'message' => 'ownerId and tableNumber are required']
            ], 400);
        }

        $owner = Owner::where('id', $ownerId)->orWhere('username', $ownerId)->first(['id', 'restaurant_name', 'logo_url', 'cuisine', 'razorpay_key_id', 'razorpay_key_secret']);
        if (!$owner) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Restaurant not found']], 404);
        }
        $ownerId = $owner->id;

        $table = Table::where('owner_id', $ownerId)
            ->where('table_number', $tableNumber)
            ->where('is_active', true)
            ->first();

        if (!$table) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Table not found or is currently inactive']], 404);
        }

        $isValid = false;
        $isExpiredToken = false;

        // 1. If a session token is present, check whether this client's previous dining session was settled
        if ($sessionToken) {
            if (SecurityService::verifySessionToken($sessionToken, $table->updated_at, $table->session_version, $table->id)) {
                $isValid = true;
            } else {
                $isExpiredToken = true;
            }
        }

        // 2. If no valid session token exists (e.g. freshly scanned QR code from camera), verify QR HMAC code
        if (!$isValid && !$isExpiredToken && $code) {
            // Check explicit QR active/version status gracefully (missing qr_codes row ALWAYS stays valid for printed QRs!)
            $qrActive = \App\Services\QRService::isActiveOrLegacy('table', $table->id);
            if (!$qrActive) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'QR_DEACTIVATED', 'message' => 'This QR code has been temporarily deactivated. Please ask a staff member for assistance.']
                ], 403);
            }
            $qrVersion = \App\Services\QRService::getEffectiveVersion('table', $table->id);
            $expectedSignature = SecurityService::getTableSignature($ownerId, $tableNumber, $qrVersion);
            if (hash_equals($expectedSignature, (string) $code)) {
                $isValid = true;
                $qrRow = \App\Services\QRService::syncQrCodeRecord(
                    $ownerId,
                    'table',
                    $table->id,
                    (string) $tableNumber,
                    $table->qr_code_data ?: \App\Services\QRService::buildTableUrl($ownerId, $tableNumber, $request->getSchemeAndHttpHost(), $qrVersion)
                );
                \App\Services\QRService::recordScan($qrRow);
            }
        }

        if (!$isValid) {
            if ($isExpiredToken) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'SESSION_EXPIRED', 'message' => 'Dining session has expired. The table bill has been settled. Please scan the table QR code again to start a new session.']
                ], 403);
            }
            return response()->json([
                'success' => false,
                'error' => ['code' => 'INVALID_SIGNATURE', 'message' => 'Access Denied: Please scan the table QR code to view the menu.']
            ], 403);
        }

        $nextSessionToken = SecurityService::generateSessionToken($table->id, $table->updated_at, $table->session_version);

        $categories = MenuCategory::where('owner_id', $ownerId)
            ->orderBy('sort_order', 'asc')
            ->get(['id', 'name', 'sort_order']);

        $items = MenuItem::where('owner_id', $ownerId)
            ->where('is_available', true)
            ->with(['category' => function ($q) {
                $q->select('id', 'name', 'sort_order');
            }])
            ->orderBy('category_id', 'asc')
            ->orderBy('created_at', 'desc')
            ->get();

        $formatted = $items->map(function ($item) {
            return [
                'id' => $item->id,
                'name' => $item->name,
                'description' => $item->description,
                'price' => (float) $item->price,
                'imageUrl' => $item->image_url,
                'preparationTime' => $item->preparation_time,
                'isVeg' => (bool) ($item->is_veg ?? true),
                'isAvailable' => (bool) $item->is_available,
                'modifiers' => $item->modifiers,
                'categoryId' => $item->category_id,
                'category' => $item->category ? [
                    'id' => $item->category->id,
                    'name' => $item->category->name,
                    'sortOrder' => $item->category->sort_order,
                ] : null,
            ];
        });

        $categorized = $categories->map(function ($cat) use ($formatted) {
            $catItems = $formatted->filter(fn($i) => $i['categoryId'] === $cat->id)->values();
            return [
                'id' => $cat->id,
                'name' => $cat->name,
                'sortOrder' => $cat->sort_order,
                'items' => $catItems,
            ];
        })->filter(fn($cat) => count($cat['items']) > 0)->values();

        $uncategorized = $formatted->filter(fn($i) => empty($i['categoryId']))->values();

        return response()->json([
            'success' => true,
            'data' => [
                'restaurant' => [
                    'id' => $owner->id,
                    'restaurantName' => $owner->restaurant_name,
                    'logoUrl' => $owner->logo_url,
                    'cuisine' => $owner->cuisine,
                    'hasPaymentKeys' => !empty($owner->razorpay_key_id) && !empty($owner->razorpay_key_secret),
                ],
                'items' => $formatted,
                'categories' => $categorized,
                'uncategorized' => $uncategorized,
                'sessionToken' => $nextSessionToken,
            ]
        ]);
    }

    public function featured(Request $request)
    {
        $restaurants = Owner::where('role', '!=', 'SUPER_ADMIN')
            ->where('show_on_landing', true)
            ->orderBy('created_at', 'asc')
            ->get([
                'id',
                'username',
                'restaurant_name as restaurantName',
                'business_type as businessType',
                'cuisine',
                'logo_url as logoUrl',
                'takeaway_enabled as takeawayEnabled',
            ]);

        return response()->json(['success' => true, 'data' => $restaurants]);
    }
}
