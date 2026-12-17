<?php

namespace App\Services;

use App\Exceptions\InvalidJwtToken;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Throwable;

class JwtTokenService
{
    public const ACCESS = 'access';

    public const REFRESH = 'refresh';

    /** @return array{token: string, jti: string, expires_at: Carbon} */
    public function issueRefresh(int $userId): array
    {
        return $this->issue(self::REFRESH, $userId, null, (int) config('jwt.refresh_ttl'));
    }

    public function issueAccess(int $userId, string $refreshTokenId): string
    {
        return $this->issue(self::ACCESS, $userId, $refreshTokenId, (int) config('jwt.access_ttl'))['token'];
    }

    /**
     * @return object{sub: string, iss: string, aud: string|array, iat: int, exp: int, jti: string, token_type: string, sid?: string}
     */
    public function decode(string $token, string $expectedType): object
    {
        try {
            $claims = JWT::decode($token, new Key($this->keyFor($expectedType), config('jwt.algorithm')));
        } catch (Throwable $exception) {
            throw new InvalidJwtToken('Invalid or expired token.', previous: $exception);
        }

        $audiences = is_array($claims->aud ?? null) ? $claims->aud : [$claims->aud ?? null];
        $issuedAt = $claims->iat ?? null;
        $expiresAt = $claims->exp ?? null;
        $subject = $claims->sub ?? null;
        $lifetime = $expectedType === self::ACCESS
            ? (int) config('jwt.access_ttl')
            : (int) config('jwt.refresh_ttl');

        if (
            ($claims->iss ?? null) !== config('jwt.issuer') ||
            ! in_array(config('jwt.audience'), $audiences, true) ||
            ($claims->token_type ?? null) !== $expectedType ||
            ! is_string($subject) || ! ctype_digit($subject) || (int) $subject < 1 ||
            ! is_string($claims->jti ?? null) || $claims->jti === '' ||
            ! is_int($issuedAt) || ! is_int($expiresAt) ||
            $issuedAt > now()->timestamp + (int) config('jwt.leeway') ||
            $expiresAt <= $issuedAt || $expiresAt - $issuedAt > ($lifetime * 60) ||
            ($expectedType === self::ACCESS && (! is_string($claims->sid ?? null) || $claims->sid === ''))
        ) {
            throw new InvalidJwtToken('Invalid token claims.');
        }

        return $claims;
    }

    /** @return array{token: string, jti: string, expires_at: Carbon} */
    private function issue(string $type, int $userId, ?string $sessionId, int $ttlMinutes): array
    {
        $now = now();
        $expiresAt = $now->copy()->addMinutes($ttlMinutes);
        $jti = (string) Str::uuid();
        $claims = [
            'iss' => config('jwt.issuer'),
            'aud' => config('jwt.audience'),
            'sub' => (string) $userId,
            'iat' => $now->timestamp,
            'exp' => $expiresAt->timestamp,
            'jti' => $jti,
            'token_type' => $type,
        ];

        if ($type === self::ACCESS) {
            $claims['sid'] = $sessionId;
        }

        return [
            'token' => JWT::encode($claims, $this->keyFor($type), config('jwt.algorithm')),
            'jti' => $jti,
            'expires_at' => $expiresAt,
        ];
    }

    private function keyFor(string $type): string
    {
        if (! in_array($type, [self::ACCESS, self::REFRESH], true)) {
            throw new InvalidJwtToken('Invalid token type.');
        }

        $rootKey = (string) config('jwt.secret');

        if (str_starts_with($rootKey, 'base64:')) {
            $decoded = base64_decode(substr($rootKey, 7), true);
            $rootKey = $decoded === false ? '' : $decoded;
        }

        if (strlen($rootKey) < 32) {
            throw new InvalidJwtToken('JWT signing key is not configured securely.');
        }

        return hash_hkdf('sha256', $rootKey, 32, 'office-equipment-catalog/jwt/'.$type);
    }
}
