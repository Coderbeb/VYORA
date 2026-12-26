<?php

namespace App\Services;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use DateTimeInterface;
use Illuminate\Support\Facades\Hash;

class SecurityService
{
    private static function getSecret(): string
    {
        $secret = config('app.jwt_secret') ?: config('app.key');
        if (empty($secret)) {
            throw new \RuntimeException('Cryptographic secret key is missing. Please configure APP_KEY or JWT_SECRET in your environment.');
        }
        return $secret;
    }

    public static function getTableSignature(string $ownerId, int $tableNumber, int $version = 1): string
    {
        $secret = self::getSecret();
        // Version 1 MUST remain byte-for-byte identical forever so already-printed QR codes never break.
        $payload = $version <= 1 ? "{$ownerId}:{$tableNumber}" : "{$ownerId}:{$tableNumber}:v{$version}";
        return substr(hash_hmac('sha256', $payload, $secret), 0, 16);
    }

    public static function getRoomSignature(string $hotelId, string $roomNumber, int $version = 1): string
    {
        $secret = self::getSecret();
        // Version 1 MUST remain byte-for-byte identical forever so already-printed room QR codes never break.
        $payload = $version <= 1 ? "room:{$hotelId}:{$roomNumber}" : "room:{$hotelId}:{$roomNumber}:v{$version}";
        return substr(hash_hmac('sha256', $payload, $secret), 0, 16);
    }

    public static function getAreaSignature(string $hotelId, string $areaCode, int $version = 1): string
    {
        $secret = self::getSecret();
        return substr(hash_hmac('sha256', "area:{$hotelId}:{$areaCode}:v{$version}", $secret), 0, 16);
    }

    public static function generateSessionToken(string $entityId, DateTimeInterface $updatedAt, ?int $sessionVersion = null): string
    {
        $secret = self::getSecret();
        $payload = [
            'entityId' => $entityId,
            'tableId' => $entityId,
            'tableUpdatedAt' => $updatedAt->getTimestamp() * 1000,
            'sessionVersion' => $sessionVersion ?? 1,
            'exp' => time() + (12 * 3600), // 12 hours
        ];

        return JWT::encode($payload, $secret, 'HS256');
    }

    public static function verifySessionToken(?string $token, DateTimeInterface $currentUpdatedAt, ?int $currentSessionVersion = null, ?string $expectedEntityId = null): bool
    {
        if (!$token) {
            return false;
        }

        try {
            $secret = self::getSecret();
            $decoded = (array) JWT::decode($token, new Key($secret, 'HS256'));

            if ($expectedEntityId !== null) {
                $tokenEntityId = $decoded['entityId'] ?? $decoded['tableId'] ?? null;
                if (!$tokenEntityId || (string) $tokenEntityId !== (string) $expectedEntityId) {
                    return false;
                }
            }

            // If sessionVersion is tracked on both token and entity, enforce version match
            if (isset($decoded['sessionVersion']) && $currentSessionVersion !== null) {
                return (int) $decoded['sessionVersion'] === (int) $currentSessionVersion;
            }

            if (!isset($decoded['tableUpdatedAt'])) {
                return false;
            }

            $tokenTime = (int) floor($decoded['tableUpdatedAt'] / 1000);
            $tableTime = (int) $currentUpdatedAt->getTimestamp();

            return $tokenTime === $tableTime;
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function generateJwtToken(array $payload): string
    {
        $secret = self::getSecret();
        $tokenData = array_merge($payload, [
            'iat' => time(),
            'exp' => time() + (30 * 24 * 3600), // 30 days
        ]);

        return JWT::encode($tokenData, $secret, 'HS256');
    }

    public static function verifyJwtToken(?string $token): ?array
    {
        if (!$token) {
            return null;
        }

        try {
            $secret = self::getSecret();
            $decoded = (array) JWT::decode($token, new Key($secret, 'HS256'));
            if (!isset($decoded['role'])) {
                $decoded['role'] = 'RESTAURANT_OWNER';
            }
            return $decoded;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
    }

    public static function comparePassword(string $password, ?string $hash): bool
    {
        if (empty($hash)) {
            return false;
        }

        return password_verify($password, $hash);
    }

    /**
     * Resolve modifier selections & price additions strictly from server-side menu configuration.
     * Prevents client-side price tampering or negative modifier deductions.
     */
    public static function resolveVerifiedItemModifiers(?array $modifiersConfig, mixed $selectedVariant, mixed $selectedAddons): array
    {
        $config = is_array($modifiersConfig) ? $modifiersConfig : [];
        $resolvedVariantName = null;
        $variantExtra = 0.0;

        if (!empty($selectedVariant)) {
            $variantName = is_array($selectedVariant)
                ? (string) ($selectedVariant['name'] ?? '')
                : (string) $selectedVariant;

            if ($variantName !== '') {
                $resolvedVariantName = $variantName;
                if (!empty($config['variants']) && is_array($config['variants'])) {
                    foreach ($config['variants'] as $configuredVariant) {
                        if (is_array($configuredVariant) && ($configuredVariant['name'] ?? null) === $variantName) {
                            $variantExtra = max(0.0, (float) ($configuredVariant['price'] ?? 0));
                            break;
                        }
                    }
                }
            }
        }

        $resolvedAddons = [];
        $addonsExtra = 0.0;
        $configuredAddonMap = [];
        if (!empty($config['addons']) && is_array($config['addons'])) {
            foreach ($config['addons'] as $configuredAddon) {
                if (is_array($configuredAddon) && isset($configuredAddon['name'])) {
                    $configuredAddonMap[(string) $configuredAddon['name']] = max(0.0, (float) ($configuredAddon['price'] ?? 0));
                }
            }
        }

        if (!empty($selectedAddons) && is_array($selectedAddons)) {
            foreach ($selectedAddons as $addon) {
                $addonName = is_array($addon) ? (string) ($addon['name'] ?? '') : (string) $addon;
                if ($addonName !== '' && array_key_exists($addonName, $configuredAddonMap)) {
                    $price = $configuredAddonMap[$addonName];
                    $resolvedAddons[] = ['name' => $addonName, 'price' => $price];
                    $addonsExtra += $price;
                }
            }
        }

        return [
            'variant_name' => $resolvedVariantName,
            'addons' => $resolvedAddons,
            'extra' => round($variantExtra + $addonsExtra, 2),
        ];
    }

    /**
     * Resolve modifier price additions strictly from server-side menu configuration.
     */
    public static function calculateVerifiedModifierAdditions(?array $modifiersConfig, mixed $selectedVariant, mixed $selectedAddons): float
    {
        return self::resolveVerifiedItemModifiers($modifiersConfig, $selectedVariant, $selectedAddons)['extra'];
    }
}
