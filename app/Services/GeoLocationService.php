<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class GeoLocationService
{
    private const ALLOWED_SHORT_HOSTS = [
        'maps.app.goo.gl',
        'goo.gl',
        'www.google.com',
        'google.com',
        'maps.google.com',
        'www.google.co.in',
        'google.co.in',
        'maps.google.co.in',
    ];

    /**
     * Extract [latitude, longitude] from a Google Maps URL (long or short).
     * Strictly whitelists Google Maps hosts when expanding short redirects to prevent SSRF.
     *
     * @return array{latitude: float, longitude: float}|null
     */
    public static function extractCoordsFromGoogleMapsUrl(?string $url, bool $allowRemoteExpand = true): ?array
    {
        if (!$url) {
            return null;
        }

        $url = trim($url);
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        $coords = self::parseCoordsFromString($url);
        if ($coords !== null) {
            return $coords;
        }

        if (!$allowRemoteExpand) {
            return null;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if (!in_array($host, ['maps.app.goo.gl', 'goo.gl'], true)) {
            return null;
        }

        $expanded = self::expandShortMapsUrl($url);
        if ($expanded) {
            return self::parseCoordsFromString($expanded);
        }

        return null;
    }

    /**
     * @return array{latitude: float, longitude: float}|null
     */
    public static function parseCoordsFromString(string $url): ?array
    {
        $decoded = urldecode($url);

        $patterns = [
            // !3d{lat}!4d{lng} (place / pin exact coordinates — prefer over viewport @lat,lng)
            '/!3d(-?\d{1,3}\.\d+)!4d(-?\d{1,3}\.\d+)/',
            // ?q=lat,lng / &query=lat,lng / &ll=lat,lng / &destination=lat,lng / &center=lat,lng
            '/[?&](?:q|query|ll|destination|center)=(-?\d{1,3}\.\d+)\s*,\s*(-?\d{1,3}\.\d+)/i',
            // /@lat,lng,zoom
            '/@(-?\d{1,3}\.\d+),(-?\d{1,3}\.\d+)/',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $decoded, $matches)) {
                $lat = (float) $matches[1];
                $lng = (float) $matches[2];
                if (self::isValidCoord($lat, $lng)) {
                    return [
                        'latitude' => round($lat, 7),
                        'longitude' => round($lng, 7),
                    ];
                }
            }
        }

        return null;
    }

    public static function isValidCoord(float $lat, float $lng): bool
    {
        return $lat >= -90.0 && $lat <= 90.0 && $lng >= -180.0 && $lng <= 180.0 && !($lat == 0.0 && $lng == 0.0);
    }

    /**
     * Haversine distance in kilometers between two coordinates (SQLite + MySQL independent).
     */
    public static function haversineDistanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadiusKm = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLng / 2) * sin($dLng / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return round($earthRadiusKm * $c, 2);
    }

    private static function expandShortMapsUrl(string $startUrl): ?string
    {
        $current = $startUrl;
        $maxHops = 4;

        try {
            for ($i = 0; $i < $maxHops; $i++) {
                $scheme = strtolower((string) parse_url($current, PHP_URL_SCHEME));
                $host = strtolower((string) parse_url($current, PHP_URL_HOST));

                if (!in_array($scheme, ['http', 'https'], true) || !in_array($host, self::ALLOWED_SHORT_HOSTS, true)) {
                    return null;
                }

                $ch = curl_init($current);
                curl_setopt_array($ch, [
                    CURLOPT_NOBODY => true,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_FOLLOWLOCATION => false,
                    CURLOPT_HEADER => true,
                    CURLOPT_TIMEOUT => 5,
                    CURLOPT_CONNECTTIMEOUT => 3,
                    CURLOPT_SSL_VERIFYPEER => true,
                ]);
                $headers = curl_exec($ch);
                $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $redirectUrl = curl_getinfo($ch, CURLINFO_REDIRECT_URL);
                curl_close($ch);

                if (!empty($redirectUrl)) {
                    $current = $redirectUrl;
                    if (self::parseCoordsFromString($current) !== null) {
                        return $current;
                    }
                    continue;
                }

                if ($code >= 300 && $code < 400 && is_string($headers) && preg_match('/^Location:\s*(.+)$/im', $headers, $m)) {
                    $current = trim($m[1]);
                    if (self::parseCoordsFromString($current) !== null) {
                        return $current;
                    }
                    continue;
                }

                break;
            }
        } catch (\Throwable $e) {
            Log::info('Google Maps short URL expansion skipped: ' . $e->getMessage());
        }

        return $current !== $startUrl ? $current : null;
    }
}
