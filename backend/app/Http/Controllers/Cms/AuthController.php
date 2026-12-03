<?php

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    private const ALLOWED_ROLES = ['admin', 'barista', 'delivery_staff'];

    public function showLogin()
    {
        if (Auth::check() && in_array(Auth::user()->role->name ?? '', self::ALLOWED_ROLES, true)) {
            return redirect()->route('cms.dashboard');
        }

        return view('cms.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('email'))
                ->with('error', 'Email hoặc mật khẩu không chính xác!');
        }

        $user = Auth::user()->load('role');

        if ($user->status !== 'active') {
            Auth::logout();
            return back()->with('error', 'Tài khoản của bạn đã bị khóa!');
        }

        if (!in_array($user->role->name ?? '', self::ALLOWED_ROLES, true)) {
            Auth::logout();
            return back()->with('error', 'Bạn không có quyền truy cập trang quản trị CMS!');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('cms.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('cms.login')->with('success', 'Đã đăng xuất thành công!');
    }
}
