<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use App\Models\User;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!Auth::check()) {
            return redirect()->route('cms.login');
        }

        $user = Auth::user();

        if (!($user instanceof User)) {
            Auth::logout();

            return redirect()->route('cms.login');
        }

        $user->loadMissing('role');

        return $next($request);
    }
}
