<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Services\CurrentProfile;
use App\Services\SupabaseAuth;
use Illuminate\Http\Request;
use RuntimeException;

class SessionController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, SupabaseAuth $auth, CurrentProfile $profiles)
    {
        try {
            if (config('session.driver') === 'cookie') {
                throw new RuntimeException('Phiên đăng nhập phải được lưu ở phía máy chủ.');
            }
            $tokens = $auth->login($request->validated('email'), $request->validated('password'));
            if (! $tokens || ! $profiles->forUser($tokens['user_id'])) {
                if ($tokens) {
                    $auth->logout($tokens['access_token']);
                }
                return back()->withErrors(['email' => 'Thông tin đăng nhập không đúng hoặc tài khoản chưa được cấp quyền.'])->onlyInput('email');
            }
        } catch (\Throwable) {
            return back()->withErrors(['email' => 'Không thể đăng nhập lúc này. Vui lòng kiểm tra kết nối và thử lại.'])->onlyInput('email');
        }

        $request->session()->regenerate();
        $request->session()->put('supabase', $tokens);

        return redirect()->intended(route('home'));
    }

    public function destroy(Request $request, SupabaseAuth $auth)
    {
        $token = $request->session()->get('supabase.access_token');
        if (is_string($token)) {
            $auth->logout($token);
        }
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
