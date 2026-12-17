<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\InvalidJwtToken;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Models\User;
use App\Services\RefreshTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;

class AuthController extends Controller
{
    private static ?string $dummyPasswordHash = null;

    public function __construct(private readonly RefreshTokenService $sessions) {}

    public function csrfCookie(): JsonResponse
    {
        return response()->json(['message' => 'CSRF cookie set.']);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();
        $email = Str::lower(trim($credentials['email']));
        $dummyHash = self::$dummyPasswordHash ??= Hash::make(Str::random(48));
        $user = User::query()->where('email', $email)->first();
        $passwordHash = $user?->password ?? $dummyHash;

        if (! Hash::check($credentials['password'], $passwordHash) || ! $user) {
            return response()->json(['message' => 'The provided credentials are invalid.'], 401);
        }

        return $this->tokenResponse($this->sessions->startSession($user), $request);
    }

    public function refresh(Request $request): JsonResponse
    {
        $refreshToken = $request->cookie(config('jwt.cookies.refresh_name'));

        if (! is_string($refreshToken) || $refreshToken === '') {
            return $this->unauthenticated($request);
        }

        try {
            $tokens = $this->sessions->rotate($refreshToken);
        } catch (InvalidJwtToken) {
            return $this->unauthenticated($request);
        }

        return $this->tokenResponse($tokens, $request);
    }

    public function logout(Request $request): JsonResponse
    {
        $refreshToken = $request->cookie(config('jwt.cookies.refresh_name'));

        if (is_string($refreshToken) && $refreshToken !== '') {
            $this->sessions->revoke($refreshToken);
        }

        return response()->json(['message' => 'Logged out.'])
            ->withCookie($this->forgetTokenCookie(config('jwt.cookies.access_name'), '/api', $request))
            ->withCookie($this->forgetTokenCookie(config('jwt.cookies.refresh_name'), '/api/auth', $request));
    }

    /** @param array{user: User, access_token: string, refresh_token: string} $tokens */
    private function tokenResponse(array $tokens, Request $request): JsonResponse
    {
        return response()->json([
            'data' => [
                'user' => [
                    'id' => $tokens['user']->id,
                    'name' => $tokens['user']->name,
                    'role' => $tokens['user']->role,
                ],
            ],
            'message' => 'Authenticated.',
        ])
            ->withCookie($this->tokenCookie(
                config('jwt.cookies.access_name'),
                $tokens['access_token'],
                (int) config('jwt.access_ttl'),
                '/api',
                $request,
            ))
            ->withCookie($this->tokenCookie(
                config('jwt.cookies.refresh_name'),
                $tokens['refresh_token'],
                (int) config('jwt.refresh_ttl'),
                '/api/auth',
                $request,
            ));
    }

    private function unauthenticated(Request $request): JsonResponse
    {
        return response()->json(['message' => 'Unauthenticated.'], 401)
            ->withCookie($this->forgetTokenCookie(config('jwt.cookies.access_name'), '/api', $request))
            ->withCookie($this->forgetTokenCookie(config('jwt.cookies.refresh_name'), '/api/auth', $request));
    }

    private function tokenCookie(string $name, string $value, int $minutes, string $path, Request $request): Cookie
    {
        return cookie(
            $name,
            $value,
            $minutes,
            $path,
            config('session.domain'),
            $this->secureCookies($request),
            true,
            false,
            config('jwt.cookies.same_site'),
        );
    }

    private function forgetTokenCookie(string $name, string $path, Request $request): Cookie
    {
        return cookie(
            $name,
            null,
            -262800,
            $path,
            config('session.domain'),
            $this->secureCookies($request),
            true,
            false,
            config('jwt.cookies.same_site'),
        );
    }

    private function secureCookies(Request $request): bool
    {
        $configured = config('jwt.cookies.secure');

        return app()->environment('production') ||
            $request->isSecure() ||
            ($configured !== null && filter_var($configured, FILTER_VALIDATE_BOOL));
    }
}
