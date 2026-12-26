<?php

namespace App\Services;

use App\Models\Owner;
use App\Models\QrCode;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class QRService
{
    /**
     * Generate an SVG data URI string for a given text payload.
     */
    public static function generateSvgDataUri(string $payload, int $size = 250): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($size, 1),
            new SvgImageBackEnd()
        );
        $writer = new Writer($renderer);
        $svgContent = $writer->writeString($payload);

        return 'data:image/svg+xml;base64,' . base64_encode($svgContent);
    }

    /**
     * Generate pure SVG XML for download.
     */
    public static function generateSvg(string $payload, int $size = 250): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($size, 1),
            new SvgImageBackEnd()
        );
        $writer = new Writer($renderer);
        return $writer->writeString($payload);
    }

    /**
     * Build the legacy dining table URL (kept permanently compatible with printed QR codes).
     */
    public static function buildTableUrl(string $ownerId, int $tableNumber, ?string $requestHost = null, int $version = 1): string
    {
        $host = $requestHost ?: config('app.url', 'http://localhost:8000');
        $host = rtrim($host, '/');
        $signature = SecurityService::getTableSignature($ownerId, $tableNumber, $version);

        return "{$host}/order/{$ownerId}/{$tableNumber}?code={$signature}";
    }

    /**
     * Alias for buildTableUrl for compatibility.
     */
    public static function buildOrderUrl(string $ownerId, int $tableNumber, ?string $requestHost = null, int $version = 1): string
    {
        return self::buildTableUrl($ownerId, $tableNumber, $requestHost, $version);
    }

    /**
     * Alias for generateSvgDataUri for compatibility.
     */
    public static function generateQRCodeDataURL(string $payload, int $size = 250): string
    {
        return self::generateSvgDataUri($payload, $size);
    }

    /**
     * Build the legacy hotel room guest portal URL (kept permanently compatible with printed QR codes).
     */
    public static function buildRoomUrl(string $hotelId, string $roomNumber, ?string $requestHost = null, int $version = 1): string
    {
        $host = $requestHost ?: config('app.url', 'http://localhost:8000');
        $host = rtrim($host, '/');
        $signature = SecurityService::getRoomSignature($hotelId, $roomNumber, $version);

        return "{$host}/room/{$hotelId}/{$roomNumber}?code={$signature}";
    }

    /**
     * Optional clean slug-based table QR URL (/r/{slug}/{shortCode}).
     */
    public static function buildSlugTableUrl(string $slug, string $shortCode, ?string $requestHost = null): string
    {
        $host = rtrim($requestHost ?: config('app.url', 'http://localhost:8000'), '/');
        return "{$host}/r/{$slug}/{$shortCode}";
    }

    /**
     * Optional clean slug-based hotel room QR URL (/h/{slug}/{shortCode}).
     */
    public static function buildSlugRoomUrl(string $slug, string $shortCode, ?string $requestHost = null): string
    {
        $host = rtrim($requestHost ?: config('app.url', 'http://localhost:8000'), '/');
        return "{$host}/h/{$slug}/{$shortCode}";
    }

    /**
     * Hotel common-area QR URL (/h/{slug}/area/{areaCode}).
     */
    public static function buildAreaUrl(string $slug, string $areaCode, ?string $requestHost = null): string
    {
        $host = rtrim($requestHost ?: config('app.url', 'http://localhost:8000'), '/');
        return "{$host}/h/{$slug}/area/{$areaCode}";
    }

    /**
     * Lazily ensure a qr_codes tracking row exists without mutating legacy tables/rooms updated_at.
     */
    public static function syncQrCodeRecord(string $ownerId, string $type, string $entityId, string $label, string $qrUrl): ?QrCode
    {
        if (!Schema::hasTable('qr_codes')) {
            return null;
        }

        $existing = QrCode::where('type', $type)->where('linked_entity_id', $entityId)->first();
        if ($existing) {
            return $existing;
        }

        $shortBase = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $label) ?: 'QR');
        $prefix = match ($type) {
            'room' => 'R',
            'area' => 'A',
            default => 'T',
        };
        $shortCode = $prefix . $shortBase . '-' . strtoupper(Str::random(4));
        while (QrCode::where('short_code', $shortCode)->exists()) {
            $shortCode = $prefix . $shortBase . '-' . strtoupper(Str::random(5));
        }

        return QrCode::create([
            'owner_id' => $ownerId,
            'type' => $type,
            'linked_entity_id' => $entityId,
            'short_code' => $shortCode,
            'qr_url' => $qrUrl,
            'is_active' => true,
            'version' => 1,
            'total_scans' => 0,
            'regenerated_count' => 0,
        ]);
    }

    /**
     * Record a QR scan safely without ever failing the guest request.
     */
    public static function recordScan(?QrCode $qr): void
    {
        if (!$qr) {
            return;
        }
        try {
            $qr->timestamps = false;
            $qr->increment('total_scans');
            $qr->last_scanned_at = now();
            $qr->save();
        } catch (\Throwable) {
            // Never interrupt guest menu loading for analytics
        }
    }

    /**
     * Resolve effective QR version (defaults to 1 for legacy unmigrated tables/rooms).
     */
    public static function getEffectiveVersion(string $type, string $entityId): int
    {
        if (!Schema::hasTable('qr_codes')) {
            return 1;
        }
        $qr = QrCode::where('type', $type)->where('linked_entity_id', $entityId)->first();
        return $qr ? max(1, (int) $qr->version) : 1;
    }

    /**
     * Check whether a managed QR is active. Missing row ALWAYS returns true for legacy QR safety.
     */
    public static function isActiveOrLegacy(string $type, string $entityId): bool
    {
        if (!Schema::hasTable('qr_codes')) {
            return true;
        }
        $qr = QrCode::where('type', $type)->where('linked_entity_id', $entityId)->first();
        return $qr ? (bool) $qr->is_active : true;
    }

    /**
     * Ensure an owner has a slug assigned for clean URLs.
     */
    public static function ensureOwnerSlug(Owner $owner): string
    {
        if (!empty($owner->slug)) {
            return $owner->slug;
        }
        $slug = Owner::generateUniqueSlug($owner->restaurant_name ?: $owner->username, $owner->id);
        $owner->timestamps = false;
        $owner->slug = $slug;
        $owner->save();
        $owner->timestamps = true;
        return $slug;
    }
}
