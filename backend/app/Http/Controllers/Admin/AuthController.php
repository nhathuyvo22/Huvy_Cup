<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class AuthController extends Controller
{
    private const ALLOWED_ROLES = ['admin', 'barista', 'delivery_staff'];

    public function showLogin()
    {
        if (Auth::check() && in_array(Auth::user()->role->name ?? '', self::ALLOWED_ROLES, true)) {
            return $this->redirectByRole(Auth::user()->role->name);
        }

        return view('admin.auth.login');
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

        $user = Auth::user();

        if (!($user instanceof User)) {
            Auth::logout();

            return back()->with('error', 'Không thể xác định tài khoản đăng nhập.');
        }

        $user->load('role');

        if ($user->status !== 'active') {
            Auth::logout();
            return back()->with('error', 'Tài khoản của bạn đã bị khóa!');
        }

        if (!in_array($user->role->name ?? '', self::ALLOWED_ROLES, true)) {
            Auth::logout();
            return back()->with('error', 'Bạn không có quyền truy cập trang quản trị!');
        }

        $request->session()->regenerate();

        if ($user->role->name === 'admin') {
            return redirect()->intended(route('admin.dashboard'));
        }

        return $this->redirectByRole($user->role->name);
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
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('success', 'Đăng xuất thành công!');
    }
}
