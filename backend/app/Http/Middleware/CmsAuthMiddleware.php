<?php

namespace App\Http\Middleware;

use App\Models\User;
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

        $user = Auth::user();

        if (!($user instanceof User)) {
            Auth::logout();

            return redirect()->route('cms.login')
                ->with('error', 'Không thể xác định tài khoản. Vui lòng đăng nhập lại.');
        }

        $user->loadMissing('role');

        return $next($request);
    }
}
