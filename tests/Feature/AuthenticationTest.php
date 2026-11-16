<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Services\CurrentProfile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['services.supabase.url' => 'https://example.supabase.co', 'services.supabase.key' => 'test-key']);
    }

    private function profile(string $role = 'owner'): Profile
    {
        $profile = new Profile;
        $profile->forceFill(['id' => 'p1', 'auth_user_id' => 'u1', 'store_id' => 'store-a', 'name' => 'Người dùng', 'role' => $role, 'is_active' => true]);
        return $profile;
    }

    private function responseTokens(): array
    {
        return ['access_token' => 'access-test', 'refresh_token' => 'refresh-test', 'expires_in' => 3600, 'user' => ['id' => 'u1']];
    }

    public function test_login_form_renders_with_validation_feedback(): void
    {
        Http::fake(['*' => Http::response([], 400)]);
        $this->from('/dang-nhap')->followingRedirects()
            ->post('/dang-nhap', ['email' => 'user@example.com', 'password' => 'wrong'])
            ->assertOk()
            ->assertSee('value="user@example.com"', false)
            ->assertSee('aria-describedby="email-error"', false)
            ->assertSee('Thông tin đăng nhập không đúng hoặc tài khoản chưa được cấp quyền.')
            ->assertSee("x-bind:type=\"show ? 'text' : 'password'\"", false)
            ->assertSee('name="_token"', false);
    }

    public function test_login_saves_tokens_only_in_session(): void
    {
        Http::fake(['*/token?grant_type=password' => Http::response($this->responseTokens())]);
        $this->mock(CurrentProfile::class)->shouldReceive('forUser')->once()->with('u1')->andReturn($this->profile());
        $response = $this->post('/dang-nhap', ['email' => 'user@example.com', 'password' => 'secret-password']);
        $response->assertRedirect('/')->assertSessionHas('supabase.user_id', 'u1');
        $response->assertDontSee('access-test')->assertDontSee('refresh-test')->assertDontSee('secret-password');
    }

    public function test_bad_password_is_rejected(): void
    {
        Http::fake(['*' => Http::response([], 400)]);
        $this->post('/dang-nhap', ['email' => 'user@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email')->assertSessionMissing('supabase');
    }

    public function test_missing_profile_is_rejected_and_session_revoked(): void
    {
        Http::fake(['*/token?grant_type=password' => Http::response($this->responseTokens()), '*/logout?scope=local' => Http::response([], 204)]);
        $this->mock(CurrentProfile::class)->shouldReceive('forUser')->once()->andReturn(null);
        $this->post('/dang-nhap', ['email' => 'user@example.com', 'password' => 'secret'])->assertSessionHasErrors('email')->assertSessionMissing('supabase');
        Http::assertSentCount(2);
    }

    public function test_expiring_session_refreshes_and_rechecks_membership(): void
    {
        Http::fake(['*/token?grant_type=refresh_token' => Http::response($this->responseTokens())]);
        $this->mock(CurrentProfile::class)->shouldReceive('forUser')->once()->with('u1')->andReturn($this->profile());
        $this->withSession(['supabase' => ['user_id' => 'u1', 'refresh_token' => 'old', 'expires_at' => time()]])->get('/')
            ->assertOk()->assertSee('Người dùng')->assertSessionHas('supabase.refresh_token', 'refresh-test');
    }

    public function test_disabled_profile_loses_access(): void
    {
        $this->mock(CurrentProfile::class)->shouldReceive('forUser')->once()->andReturn(null);
        $this->withSession(['supabase' => ['user_id' => 'u1', 'refresh_token' => 'old', 'expires_at' => time() + 3600]])->get('/')
            ->assertRedirect(route('login'))->assertSessionMissing('supabase');
    }

    public function test_invalid_refresh_clears_session(): void
    {
        Http::fake(['*' => Http::response([], 400)]);
        $this->withSession(['supabase' => ['user_id' => 'u1', 'refresh_token' => 'expired', 'expires_at' => time()]])->get('/')
            ->assertRedirect(route('login'))->assertSessionMissing('supabase');
    }

    public function test_login_is_rate_limited(): void
    {
        Http::fake(['*' => Http::response([], 400)]);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/dang-nhap', ['email' => 'user@example.com', 'password' => 'wrong']);
        }
        $this->post('/dang-nhap', ['email' => 'user@example.com', 'password' => 'wrong'])->assertStatus(429);
        Http::assertSentCount(5);
    }

    public function test_logout_clears_local_session(): void
    {
        Http::fake(['*' => Http::response([], 204)]);
        $this->withSession(['supabase' => ['access_token' => 'token']])->post('/dang-xuat')->assertRedirect(route('login'))->assertSessionMissing('supabase');
    }

    public function test_cookie_session_driver_is_rejected(): void
    {
        config(['session.driver' => 'cookie']);
        Http::fake();
        $this->post('/dang-nhap', ['email' => 'user@example.com', 'password' => 'secret'])
            ->assertSessionHasErrors('email')->assertSessionMissing('supabase');
        Http::assertNothingSent();
    }

    public function test_auth_service_network_error_does_not_create_session(): void
    {
        Http::fake(['*' => fn () => throw new \Illuminate\Http\Client\ConnectionException('Offline')]);
        $this->post('/dang-nhap', ['email' => 'user@example.com', 'password' => 'secret'])
            ->assertSessionHasErrors('email')->assertSessionMissing('supabase');
    }

    public function test_refresh_for_another_user_is_rejected(): void
    {
        $tokens = $this->responseTokens();
        $tokens['user']['id'] = 'different-user';
        Http::fake(['*/token?grant_type=refresh_token' => Http::response($tokens)]);
        $this->withSession(['supabase' => ['user_id' => 'u1', 'refresh_token' => 'old', 'expires_at' => time()]])
            ->get('/')->assertRedirect(route('login'))->assertSessionMissing('supabase');
    }

    public function test_cross_store_request_is_forbidden(): void
    {
        \Illuminate\Support\Facades\Route::middleware(['web', 'supabase.auth'])->get('/test-store/{store}', function (string $store) {
            Gate::authorize('access-store', $store);
            return 'ok';
        });
        $this->mock(CurrentProfile::class)->shouldReceive('forUser')->twice()->with('u1')->andReturn($this->profile('staff'));
        $session = ['supabase' => ['user_id' => 'u1', 'refresh_token' => 'token', 'expires_at' => time() + 3600]];
        $this->withSession($session)->get('/test-store/store-a')->assertOk();
        $this->withSession($session)->get('/test-store/store-b')->assertForbidden();
    }

    public function test_owner_staff_and_cross_store_gates(): void
    {
        $owner = $this->profile();
        $staff = $this->profile('staff');
        $this->assertTrue(Gate::forUser($owner)->allows('manage-store'));
        $this->assertFalse(Gate::forUser($staff)->allows('manage-store'));
        $this->assertTrue(Gate::forUser($staff)->allows('access-store', 'store-a'));
        $this->assertFalse(Gate::forUser($owner)->allows('access-store', 'store-b'));
    }
}
