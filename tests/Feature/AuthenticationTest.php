<?php

namespace Tests\Feature;

use App\Models\RefreshTokenSession;
use App\Models\User;
use App\Services\RefreshTokenService;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['api', 'web', 'jwt.auth', 'role:admin'])
            ->get('/api/_test/admin', fn (Request $request) => response()->json(['id' => $request->user()->id]));
        Route::middleware(['api', 'web', 'jwt.auth', 'role:viewer'])
            ->get('/api/_test/viewer', fn (Request $request) => response()->json(['id' => $request->user()->id]));
    }

    protected function tearDown(): void
    {
        JWT::$timestamp = null;

        parent::tearDown();
    }

    public function test_login_issues_short_lived_http_only_cookies_and_persists_only_refresh_hash(): void
    {
        config(['jwt.cookies.secure' => true]);
        $user = User::factory()->create(['role' => 'admin']);

        $response = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.role', 'admin');

        $accessCookie = $response->getCookie(config('jwt.cookies.access_name'), false);
        $refreshCookie = $response->getCookie(config('jwt.cookies.refresh_name'), false);

        $this->assertNotNull($accessCookie);
        $this->assertNotNull($refreshCookie);
        $this->assertTrue($accessCookie->isHttpOnly());
        $this->assertTrue($refreshCookie->isHttpOnly());
        $this->assertTrue($accessCookie->isSecure());
        $this->assertTrue($refreshCookie->isSecure());
        $this->assertSame('lax', $accessCookie->getSameSite());
        $this->assertSame('/api', $accessCookie->getPath());
        $this->assertSame('/api/auth', $refreshCookie->getPath());
        $this->assertDatabaseCount('refresh_token_sessions', 1);
        $this->assertSame(64, strlen(RefreshTokenSession::query()->firstOrFail()->token_hash));
    }

    public function test_login_uses_the_same_safe_error_for_unknown_email_and_wrong_password(): void
    {
        $user = User::factory()->create();

        $unknown = $this->postJson('/api/auth/login', [
            'email' => 'missing@example.test',
            'password' => 'incorrect',
        ]);
        $wrongPassword = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'incorrect',
        ]);

        $unknown->assertUnauthorized();
        $wrongPassword->assertUnauthorized();
        $this->assertSame($unknown->json('message'), $wrongPassword->json('message'));
    }

    public function test_refresh_rotates_tokens_and_replaying_old_refresh_revokes_the_chain(): void
    {
        $user = User::factory()->create();
        $login = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk();
        $oldRefreshCookie = $login->getCookie(config('jwt.cookies.refresh_name'));

        $rotated = $this->withCookie(config('jwt.cookies.refresh_name'), $oldRefreshCookie->getValue())
            ->withCredentials()
            ->postJson('/api/auth/refresh')
            ->assertOk();
        $newRefreshCookie = $rotated->getCookie(config('jwt.cookies.refresh_name'));

        $this->assertNotNull($newRefreshCookie);
        $this->assertDatabaseCount('refresh_token_sessions', 2);
        $this->assertSame(1, RefreshTokenSession::query()->whereNull('revoked_at')->count());

        $this->withCookie(config('jwt.cookies.refresh_name'), $oldRefreshCookie->getValue())
            ->withCredentials()
            ->postJson('/api/auth/refresh')
            ->assertUnauthorized();

        $this->assertSame(0, RefreshTokenSession::query()->whereNull('revoked_at')->count());
    }

    public function test_logout_revokes_refresh_session_and_clears_both_token_cookies(): void
    {
        $user = User::factory()->create();
        $login = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk();
        $refreshCookie = $login->getCookie(config('jwt.cookies.refresh_name'));

        $this->withCookie(config('jwt.cookies.refresh_name'), $refreshCookie->getValue())
            ->withCredentials()
            ->postJson('/api/auth/refresh')
            ->assertOk();

        $logout = $this->withCookie(config('jwt.cookies.refresh_name'), $refreshCookie->getValue())
            ->withCredentials()
            ->postJson('/api/auth/logout')
            ->assertOk();

        $this->assertNotNull($logout->getCookie(config('jwt.cookies.access_name'), false));
        $this->assertNotNull($logout->getCookie(config('jwt.cookies.refresh_name'), false));
        $this->assertSame(0, RefreshTokenSession::query()->whereNull('revoked_at')->count());
    }

    public function test_api_authentication_returns_json_401_and_role_middleware_reads_current_database_role(): void
    {
        $this->getJson('/api/_test/admin')
            ->assertUnauthorized()
            ->assertJson(['message' => 'Unauthenticated.']);

        $viewer = User::factory()->create(['role' => 'viewer']);
        $viewerTokens = app(RefreshTokenService::class)->startSession($viewer);

        $this->withHeader('Authorization', 'Bearer '.$viewerTokens['access_token'])
            ->getJson('/api/_test/admin')
            ->assertForbidden();

        $viewer->forceFill(['role' => 'admin'])->save();

        $this->withHeader('Authorization', 'Bearer '.$viewerTokens['access_token'])
            ->getJson('/api/_test/admin')
            ->assertOk();
    }

    public function test_access_token_expires_and_refresh_token_cannot_be_used_as_access(): void
    {
        $user = User::factory()->create();
        $tokens = app(RefreshTokenService::class)->startSession($user);

        $this->withHeader('Authorization', 'Bearer '.$tokens['refresh_token'])
            ->getJson('/api/_test/viewer')
            ->assertUnauthorized();

        $this->travel((int) config('jwt.access_ttl') + 1)->minutes();
        JWT::$timestamp = now()->timestamp;

        $this->withHeader('Authorization', 'Bearer '.$tokens['access_token'])
            ->getJson('/api/_test/viewer')
            ->assertUnauthorized();
    }

    public function test_login_rate_limit_returns_429(): void
    {
        $user = User::factory()->create();
        $payload = ['email' => $user->email, 'password' => 'wrong'];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/auth/login', $payload)->assertUnauthorized();
        }

        $this->postJson('/api/auth/login', $payload)->assertTooManyRequests();
    }

    public function test_csrf_endpoint_sets_a_javascript_readable_csrf_cookie_but_token_cookies_remain_http_only(): void
    {
        $response = $this->getJson('/api/auth/csrf-cookie')->assertOk();
        $csrfCookie = $response->getCookie('XSRF-TOKEN', false);

        $this->assertNotNull($csrfCookie);
        $this->assertFalse($csrfCookie->isHttpOnly());
        $loginRoute = Route::getRoutes()->getByName('api.auth.login');
        $this->assertContains('web', $loginRoute->gatherMiddleware());
    }
}
