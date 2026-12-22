<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    private const ALLOWED_ROLES = ['admin', 'barista', 'delivery_staff'];
    private const MAX_LOGIN_ATTEMPTS = 5;
    private const DECAY_SECONDS = 60;

    public function showLogin(Request $request)
    {
        if (Auth::check()) {
            $user = Auth::user();

            if (!($user instanceof User)) {
                $this->forceLogout($request);

                return view('admin.auth.login');
            }

            $user->loadMissing('role');

            if ($user->status !== 'active' || !in_array($user->role?->name, self::ALLOWED_ROLES, true)) {
                $this->forceLogout($request);

                return view('admin.auth.login');
            }

            return $this->redirectByRole($user->role->name);
        }

        return view('admin.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $throttleKey = $this->throttleKey($request, $credentials['email']);

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_LOGIN_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $request->flashOnly('email');
            session()->now('error', "Bạn đã đăng nhập thất bại quá nhiều lần. Vui lòng thử lại sau {$seconds} giây.");

            return response()->view('admin.auth.login', [], 429);
        }

        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            return back()
                ->withInput($request->only('email'))
                ->with('error', 'Email hoặc mật khẩu không chính xác!');
        }

        $user = Auth::user();

        if (!($user instanceof User)) {
            $this->forceLogout($request);
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            return back()
                ->withInput($request->only('email'))
                ->with('error', 'Không thể xác định tài khoản đăng nhập.');
        }

        $user->loadMissing('role');

        if ($user->status !== 'active') {
            $this->forceLogout($request);
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            return back()
                ->withInput($request->only('email'))
                ->with('error', 'Tài khoản của bạn đã bị khóa!');
        }

        $roleName = $user->role?->name;

        if (!in_array($roleName, self::ALLOWED_ROLES, true)) {
            $this->forceLogout($request);
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            return back()
                ->withInput($request->only('email'))
                ->with('error', 'Bạn không có quyền truy cập trang quản trị!');
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        if ($roleName === 'admin') {
            return redirect()->intended(route('admin.dashboard'));
        }

        return $this->redirectByRole($roleName);
    }

    private function throttleKey(Request $request, string $email): string
    {
        return Str::transliterate(Str::lower(trim($email)) . '|' . $request->ip());
    }

    private function forceLogout(Request $request): void
    {
        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();
    }

    private function redirectByRole(string $role)
    {
        return redirect($this->redirectUrlByRole($role));
    }

    private function redirectUrlByRole(string $role): string
    {
        return $role === 'admin' ? route('admin.dashboard') : route('admin.orders.index');
    }

    public function logout(Request $request)
    {
        $this->forceLogout($request);

        return redirect()->route('admin.login')->with('success', 'Đăng xuất thành công!');
    }
}
