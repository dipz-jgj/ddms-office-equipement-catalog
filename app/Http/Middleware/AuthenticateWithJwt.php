<?php

namespace App\Http\Middleware;

use App\Exceptions\InvalidJwtToken;
use App\Models\RefreshTokenSession;
use App\Models\User;
use App\Services\JwtTokenService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateWithJwt
{
    public function __construct(private readonly JwtTokenService $tokens) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken() ?: $request->cookie(config('jwt.cookies.access_name'));

        if (! is_string($token) || $token === '') {
            return $this->unauthenticated($request);
        }

        try {
            $claims = $this->tokens->decode($token, JwtTokenService::ACCESS);
        } catch (InvalidJwtToken) {
            return $this->unauthenticated($request);
        }

        $sessionIsActive = RefreshTokenSession::query()
            ->where('token_id', $claims->sid)
            ->where('user_id', (int) $claims->sub)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->exists();

        $user = $sessionIsActive ? User::query()->find((int) $claims->sub) : null;

        if (! $user) {
            return $this->unauthenticated($request);
        }

        $request->setUserResolver(static fn (): User => $user);

        return $next($request);
    }

    private function unauthenticated(Request $request): Response
    {
        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        return redirect()->route('login');
    }
}
