<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CmsAuthMiddleware
{
    private const ALLOWED_ROLES = ['admin', 'barista', 'delivery_staff'];

    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return redirect()->route('cms.login')->with('error', 'Vui lòng đăng nhập để truy cập CMS!');
        }

        $user = Auth::user()->loadMissing('role');

        if ($user->status !== 'active' || !in_array($user->role->name ?? '', self::ALLOWED_ROLES, true)) {
            Auth::logout();
            return redirect()->route('cms.login')->with('error', 'Bạn không có quyền truy cập trang quản trị!');
        }

        return $next($request);
    }
}
