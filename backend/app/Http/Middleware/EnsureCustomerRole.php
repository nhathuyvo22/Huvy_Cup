<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCustomerRole
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! ($user instanceof User)) {
            return response()->json([
                'message' => 'Bạn chưa đăng nhập.',
            ], 401);
        }

        $user->loadMissing('role');

        if ($user->role?->name !== 'customer') {
            return response()->json([
                'message' => 'Tài khoản này không được phép truy cập API khách hàng.',
            ], 403);
        }

        return $next($request);
    }
}
