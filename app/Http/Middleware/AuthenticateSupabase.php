<?php

namespace App\Http\Middleware;

use App\Services\CurrentProfile;
use App\Services\SupabaseAuth;
use Closure;
use Illuminate\Http\Request;

class AuthenticateSupabase
{
    public function __construct(private SupabaseAuth $auth, private CurrentProfile $profiles) {}

    public function handle(Request $request, Closure $next)
    {
        $tokens = $request->session()->get('supabase');
        try {
            if (config('session.driver') === 'cookie' || ! is_array($tokens) || ! is_string($tokens['user_id'] ?? null) || ! is_string($tokens['refresh_token'] ?? null)) {
                throw new \RuntimeException;
            }
            if (($tokens['expires_at'] ?? 0) <= time() + 60) {
                $refreshed = $this->auth->refresh($tokens['refresh_token']);
                if (! $refreshed || $refreshed['user_id'] !== $tokens['user_id']) {
                    throw new \RuntimeException;
                }
                $tokens = $refreshed;
                $request->session()->put('supabase', $tokens);
            }
            $profile = $this->profiles->forUser($tokens['user_id']);
            if (! $profile) {
                throw new \RuntimeException;
            }
            $request->setUserResolver(fn () => $profile);
            \Illuminate\Support\Facades\Auth::setUser($profile);
        } catch (\Throwable) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'Phiên đăng nhập không còn khả dụng. Vui lòng đăng nhập lại.']);
        }

        return $next($request);
    }
}
