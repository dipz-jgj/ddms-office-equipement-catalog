<?php

namespace App\Services;

use App\Exceptions\InvalidJwtToken;
use App\Models\RefreshTokenSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RefreshTokenService
{
    public function __construct(private readonly JwtTokenService $tokens) {}

    /** @return array{user: User, access_token: string, refresh_token: string} */
    public function startSession(User $user): array
    {
        return DB::transaction(function () use ($user): array {
            $refresh = $this->tokens->issueRefresh($user->id);
            $session = RefreshTokenSession::create([
                'user_id' => $user->id,
                'token_id' => $refresh['jti'],
                'token_hash' => hash('sha256', $refresh['token']),
                'expires_at' => $refresh['expires_at'],
            ]);

            return [
                'user' => $user,
                'access_token' => $this->tokens->issueAccess($user->id, $session->token_id),
                'refresh_token' => $refresh['token'],
            ];
        });
    }

    /** @return array{user: User, access_token: string, refresh_token: string} */
    public function rotate(string $rawToken): array
    {
        $claims = $this->tokens->decode($rawToken, JwtTokenService::REFRESH);

        $result = DB::transaction(function () use ($claims, $rawToken): array {
            $session = RefreshTokenSession::query()
                ->where('token_id', $claims->jti)
                ->lockForUpdate()
                ->first();

            if (! $session || ! hash_equals($session->token_hash, hash('sha256', $rawToken))) {
                return ['rejected' => true];
            }

            if ($session->revoked_at || $session->expires_at->isPast()) {
                if ($session->revoked_at) {
                    $this->revokeDescendants($session);
                }

                return ['rejected' => true];
            }

            $user = User::query()->find($session->user_id);

            if (! $user) {
                $session->forceFill(['revoked_at' => now()])->save();

                return ['rejected' => true];
            }

            $replacement = $this->tokens->issueRefresh($user->id);
            $replacementSession = RefreshTokenSession::create([
                'user_id' => $user->id,
                'token_id' => $replacement['jti'],
                'token_hash' => hash('sha256', $replacement['token']),
                'expires_at' => $replacement['expires_at'],
            ]);

            $session->forceFill([
                'revoked_at' => now(),
                'replaced_by_id' => $replacementSession->id,
            ])->save();

            return [
                'user' => $user,
                'access_token' => $this->tokens->issueAccess($user->id, $replacementSession->token_id),
                'refresh_token' => $replacement['token'],
            ];
        });

        if (isset($result['rejected'])) {
            throw new InvalidJwtToken('Refresh token is no longer valid.');
        }

        return $result;
    }

    public function revoke(string $rawToken): void
    {
        try {
            $claims = $this->tokens->decode($rawToken, JwtTokenService::REFRESH);
        } catch (InvalidJwtToken) {
            return;
        }

        DB::transaction(function () use ($claims, $rawToken): void {
            $session = RefreshTokenSession::query()
                ->where('token_id', $claims->jti)
                ->lockForUpdate()
                ->first();

            if ($session && hash_equals($session->token_hash, hash('sha256', $rawToken))) {
                if ($session->revoked_at) {
                    $this->revokeDescendants($session);
                } else {
                    $session->forceFill(['revoked_at' => now()])->save();
                }
            }
        });
    }

    private function revokeDescendants(RefreshTokenSession $session): void
    {
        $nextId = $session->replaced_by_id;
        $visited = [];

        while ($nextId && ! isset($visited[$nextId])) {
            $visited[$nextId] = true;
            $descendant = RefreshTokenSession::query()->lockForUpdate()->find($nextId);

            if (! $descendant) {
                break;
            }

            if (! $descendant->revoked_at) {
                $descendant->forceFill(['revoked_at' => now()])->save();
            }

            $nextId = $descendant->replaced_by_id;
        }
    }
}
