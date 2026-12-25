<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Requests\Api\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    private const MAX_LOGIN_ATTEMPTS = 5;
    private const DECAY_SECONDS = 60;

    public function register(RegisterRequest $request): JsonResponse
    {
        $customerRole = Role::query()->where('name', 'customer')->first();

        if (! $customerRole) {
            Log::error('Missing customer role during API registration.');

            return response()->json([
                'message' => 'Hệ thống chưa được cấu hình vai trò khách hàng.',
            ], 500);
        }

        $data = $request->validated();
        unset($data['password_confirmation']);

        // Always enforce customer role and active status from backend.
        $data['role_id'] = $customerRole->id;
        $data['status'] = 'active';

        try {
            $user = User::create($data);
        } catch (UniqueConstraintViolationException) {
            return response()->json([
                'message' => 'Email hoặc số điện thoại này đã được sử dụng.',
            ], 422);
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) === '23000' && (int) ($e->errorInfo[1] ?? 0) === 1062) {
                return response()->json([
                    'message' => 'Email hoặc số điện thoại này đã được sử dụng.',
                ], 422);
            }

            Log::error('Unexpected database error during API registration.', [
                'operation' => 'api.register',
                'exception' => get_class($e),
                'sql_state' => $e->errorInfo[0] ?? null,
                'driver_code' => $e->errorInfo[1] ?? null,
            ]);

            return response()->json([
                'message' => 'Không thể đăng ký tài khoản lúc này. Vui lòng thử lại.',
            ], 500);
        }

        $user->load('role');
        $token = $user->createToken('mobile-app')->plainTextToken;

        return response()->json([
            'message' => 'Đăng ký tài khoản thành công.',
            'data' => [
                'user' => new UserResource($user),
                'token' => $token,
                'token_type' => 'Bearer',
            ],
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();
        $throttleKey = $this->throttleKey($request, $credentials['email']);

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_LOGIN_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return response()->json([
                'message' => "Bạn đã đăng nhập thất bại quá nhiều lần. Vui lòng thử lại sau {$seconds} giây.",
                'retry_after' => $seconds,
            ], 429);
        }

        $user = User::query()
            ->with('role')
            ->where('email', $credentials['email'])
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            return response()->json([
                'message' => 'Email hoặc mật khẩu không chính xác.',
            ], 401);
        }

        if ($user->status !== 'active') {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            return response()->json([
                'message' => 'Tài khoản của bạn đã bị khóa.',
            ], 403);
        }

        if ($user->role?->name !== 'customer') {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            return response()->json([
                'message' => 'Tài khoản này không được phép đăng nhập ứng dụng khách hàng.',
            ], 403);
        }

        RateLimiter::clear($throttleKey);

        $deviceName = $credentials['device_name'] ?? 'mobile-app';
        $token = $user->createToken($deviceName)->plainTextToken;

        return response()->json([
            'message' => 'Đăng nhập thành công.',
            'data' => [
                'user' => new UserResource($user),
                'token' => $token,
                'token_type' => 'Bearer',
            ],
        ], 200);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()?->currentAccessToken();

        if ($token && method_exists($token, 'delete')) {
            $token->delete();
        }

        return response()->json([
            'message' => 'Đăng xuất thành công.',
        ], 200);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->loadMissing('role');

        return response()->json([
            'data' => new UserResource($user),
        ], 200);
    }

    private function throttleKey(Request $request, string $email): string
    {
        return 'api-login:' . Str::transliterate(Str::lower(trim($email)) . '|' . $request->ip());
    }
}
