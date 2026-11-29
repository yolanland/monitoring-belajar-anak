<?php

namespace App\Libraries;

/**
 * JwtHelper — Lightweight HMAC-SHA256 Token Signer & Verifier for RESTful API
 */
class JwtHelper
{
    private static function getSecret(): string
    {
        $envSecret = env('encryption.key', '');
        return $envSecret !== '' ? (string) $envSecret : 'monitoring-ci4-rest-api-secret-key-2026';
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        return (string) base64_decode(strtr($data, '-_', '+/'));
    }

    /**
     * Generate a signed JWT token.
     *
     * @param array<string, mixed> $payload
     * @param int                  $ttlSeconds Default 24 hours
     */
    public static function encode(array $payload, int $ttlSeconds = 86400): string
    {
        $header = ['alg' => 'HS256', 'typ' => 'JWT'];
        $payload['iat'] = time();
        $payload['exp'] = time() + $ttlSeconds;

        $segments = [
            self::base64UrlEncode((string) json_encode($header)),
            self::base64UrlEncode((string) json_encode($payload)),
        ];

        $signingInput = implode('.', $segments);
        $signature    = hash_hmac('sha256', $signingInput, self::getSecret(), true);
        $segments[]   = self::base64UrlEncode($signature);

        return implode('.', $segments);
    }

    /**
     * Verify and decode a JWT token.
     *
     * @return array<string, mixed>|null
     */
    public static function decode(string $token): ?array
    {
        $parts = explode('.', trim($token));
        if (count($parts) !== 3) {
            return null;
        }

        [$headB64, $bodyB64, $sigB64] = $parts;
        $signingInput = $headB64 . '.' . $bodyB64;
        $expectedSig  = self::base64UrlEncode(hash_hmac('sha256', $signingInput, self::getSecret(), true));

        if (! hash_equals($expectedSig, $sigB64)) {
            return null;
        }

        $payload = json_decode(self::base64UrlDecode($bodyB64), true);
        if (! is_array($payload)) {
            return null;
        }

        if (isset($payload['exp']) && (int) $payload['exp'] < time()) {
            return null;
        }

        return $payload;
    }
}

