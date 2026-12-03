<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!Auth::check()) {
            return redirect()->route('cms.login');
        }

        $user = Auth::user()->loadMissing('role');
        $userRole = $user->role->name ?? '';

        if (!in_array($userRole, $roles, true)) {
            abort(403, 'Bạn không có quyền truy cập chức năng này!');
        }

        return $next($request);
    }
}
