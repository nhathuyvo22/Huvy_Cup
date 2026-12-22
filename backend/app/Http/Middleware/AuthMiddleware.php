<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthMiddleware
{
    private const ALLOWED_ROLES = ['admin', 'barista', 'delivery_staff'];

    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return redirect()->route('admin.login')->with('error', 'Vui lòng đăng nhập để truy cập trang quản trị!');
        }

        $user = Auth::user();

        if (!($user instanceof User)) {
            $this->forceLogout($request);

            return redirect()->route('admin.login')
                ->with('error', 'Không thể xác định tài khoản. Vui lòng đăng nhập lại.');
        }

        if ($user->status !== 'active') {
            $this->forceLogout($request);

            return redirect()->route('admin.login')
                ->with('error', 'Tài khoản của bạn đã bị khóa!');
        }

        $user->loadMissing('role');

        if (!in_array($user->role?->name, self::ALLOWED_ROLES, true)) {
            $this->forceLogout($request);

            return redirect()->route('admin.login')
                ->with('error', 'Bạn không có quyền truy cập trang quản trị!');
        }

        return $next($request);
    }

    private function forceLogout(Request $request): void
    {
        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();
    }
}
