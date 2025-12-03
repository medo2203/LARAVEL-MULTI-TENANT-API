<?php

namespace App\Services;

use App\Models\User;
use App\Services\Contracts\JwtServiceInterface;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Carbon\Carbon;

/**
 * Native JWT Service Implementation
 * Enterprise-grade JWT handling using only native PHP functions
 * No external dependencies for maximum security and control
 */
class JwtService implements JwtServiceInterface
{
    private string $secretKey;
    private string $algorithm;
    private int $accessTokenLifetime;
    private string $issuer;
    private string $audience;

    public function __construct()
    {
        $this->secretKey = config('app.key');
        $this->algorithm = 'HS256'; // HMAC SHA-256
        $this->accessTokenLifetime = config('auth.jwt.access_token_lifetime', 3600); // 1 hour default
        $this->issuer = config('app.name', 'ExportPro');
        $this->audience = config('app.url', 'localhost');
    }

    /**
     * Generate access token for user
     */
    public function generateAccessToken(User $user): string
    {
        $now = Carbon::now();
        $expiry = $now->copy()->addSeconds($this->accessTokenLifetime);

        // JWT Header
        $header = [
            'typ' => 'JWT',
            'alg' => $this->algorithm,
        ];

        // JWT Payload with custom claims for multi-tenant
        $payload = [
            // Standard JWT claims
            'iss' => $this->issuer,           // Issuer
            'aud' => $this->audience,         // Audience
            'iat' => $now->timestamp,         // Issued at
            'nbf' => $now->timestamp,         // Not before
            'exp' => $expiry->timestamp,      // Expires at
            'jti' => Str::uuid()->toString(), // JWT ID (unique identifier)

            // Custom claims for our multi-tenant system
            'sub' => $user->id,               // Subject (User ID)
            'role' => $user->role->value,     // User role
            'tenant_id' => $user->tenant_id,  // User's tenant
            'username' => $user->username,    // For logging/debugging
            'is_super_admin' => $user->isSuperAdmin(), // Quick admin check
        ];

        // Log token generation for audit
        \App\Services\AuthLogService::logTokenGenerated([
            'user_id' => $user->id,
            'role' => $user->role->value,
            'tenant_id' => $user->tenant_id,
            'expires_at' => $expiry->toISOString(),
        ]);

        return $this->encodeJwt($header, $payload);
    }

    /**
     * Generate cryptographically secure refresh token
     */
    public function generateRefreshToken(): string
    {
        return bin2hex(random_bytes(64)); // 128 character hex string
    }

    /**
     * Validate and decode JWT token
     */
    public function validateToken(string $token): ?array
    {
        try {
            // Split JWT into parts
            $parts = explode('.', $token);
            if (count($parts) !== 3) {
                throw new \InvalidArgumentException('Invalid JWT format');
            }

            [$headerB64, $payloadB64, $signature] = $parts;

            // Decode header and payload
            $header = json_decode($this->base64UrlDecode($headerB64), true);
            $payload = json_decode($this->base64UrlDecode($payloadB64), true);

            if (!$header || !$payload) {
                throw new \InvalidArgumentException('Invalid JWT header or payload');
            }

            // Verify algorithm
            if ($header['alg'] !== $this->algorithm) {
                throw new \InvalidArgumentException('Invalid algorithm');
            }

            // Verify signature
            $expectedSignature = $this->generateSignature($headerB64 . '.' . $payloadB64);
            if (!hash_equals($expectedSignature, $signature)) {
                throw new \InvalidArgumentException('Invalid signature');
            }

            // Verify standard claims
            $now = Carbon::now()->timestamp;

            if (isset($payload['exp']) && $payload['exp'] < $now) {
                throw new \InvalidArgumentException('Token expired');
            }

            if (isset($payload['nbf']) && $payload['nbf'] > $now) {
                throw new \InvalidArgumentException('Token not yet valid');
            }

            if (isset($payload['iss']) && $payload['iss'] !== $this->issuer) {
                throw new \InvalidArgumentException('Invalid issuer');
            }

            return $payload;

        } catch (\Exception $e) {
            \App\Services\AuthLogService::logTokenValidationFailed([
                'error' => $e->getMessage(),
                'token_snippet' => substr($token, 0, 50) . '...',
            ]);
            return null;
        }
    }

    /**
     * Extract user ID from token
     */
    public function getUserIdFromToken(string $token): ?int
    {
        $payload = $this->validateToken($token);
        return $payload['sub'] ?? null;
    }

    /**
     * Extract tenant ID from token
     */
    public function getTenantIdFromToken(string $token): ?int
    {
        $payload = $this->validateToken($token);
        if (!$payload) {
            return null;
        }

        return $payload['tenant_id'] ?? null;
    }

    /**
     * Check if token is expired without full validation
     */
    public function isTokenExpired(string $token): bool
    {
        try {
            $parts = explode('.', $token);
            if (count($parts) !== 3) {
                return true;
            }

            $payload = json_decode($this->base64UrlDecode($parts[1]), true);
            if (!$payload || !isset($payload['exp'])) {
                return true;
            }

            return $payload['exp'] < Carbon::now()->timestamp;
        } catch (\Exception) {
            return true;
        }
    }

    /**
     * Get token payload without validation (for debugging)
     */
    public function getTokenPayload(string $token): ?array
    {
        try {
            $parts = explode('.', $token);
            if (count($parts) !== 3) {
                return null;
            }

            return json_decode($this->base64UrlDecode($parts[1]), true);
        } catch (\Exception) {
            return null;
        }
    }

    /**
     * Encode JWT token
     */
    private function encodeJwt(array $header, array $payload): string
    {
        $headerB64 = $this->base64UrlEncode(json_encode($header));
        $payloadB64 = $this->base64UrlEncode(json_encode($payload));
        $signature = $this->generateSignature($headerB64 . '.' . $payloadB64);

        return $headerB64 . '.' . $payloadB64 . '.' . $signature;
    }

    /**
     * Generate HMAC signature
     */
    private function generateSignature(string $data): string
    {
        $signature = hash_hmac('sha256', $data, $this->secretKey, true);
        return $this->base64UrlEncode($signature);
    }

    /**
     * Base64 URL encode (RFC 7515)
     */
    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Base64 URL decode (RFC 7515)
     */
    private function base64UrlDecode(string $data): string
    {
        return base64_decode(strtr($data, '-_', '+/'));
    }
}