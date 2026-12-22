<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class UserController extends Controller
{
    public const ALLOWED_ROLES = [
        'admin',
        'barista',
        'delivery_staff',
        'customer',
    ];

    public function index()
    {
        $users = User::with('role')->latest()->paginate(10);

        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        $roles = $this->allowedRoles();

        return view('admin.users.form', ['user' => new User(), 'roles' => $roles]);
    }

    public function store(StoreUserRequest $request)
    {
        $data = $request->validated();
        unset($data['password_confirmation']);

        try {
            User::create($data);
        } catch (UniqueConstraintViolationException $e) {
            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->with('error', 'Email hoặc số điện thoại này đã được sử dụng.');
        } catch (QueryException $e) {
            if ($this->isUniqueViolation($e)) {
                return back()
                    ->withInput($request->except(['password', 'password_confirmation']))
                    ->with('error', 'Email hoặc số điện thoại này đã được sử dụng.');
            }

            Log::error('Unexpected database error during user operation.', [
                'operation' => 'store',
                'exception' => get_class($e),
                'sql_state' => $e->errorInfo[0] ?? null,
                'driver_code' => $e->errorInfo[1] ?? null,
            ]);

            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->with('error', 'Không thể tạo người dùng lúc này. Vui lòng thử lại.');
        }

        return redirect()->route('admin.users.index')->with('success', 'Thêm người dùng thành công!');
    }

    public function edit(User $user)
    {
        $roles = $this->allowedRoles();

        return view('admin.users.form', compact('user', 'roles'));
    }

    public function update(UpdateUserRequest $request, User $user)
    {
        $data = $request->validated();
        unset($data['password_confirmation']);

        try {
            $result = DB::transaction(function () use ($user, $data): array {
                // Consistent lock order: always lock 'admin' role first, then user records.
                $adminRole = Role::query()->where('name', 'admin')->lockForUpdate()->first();

                $actorId = Auth::id();
                $actor = User::query()->whereKey($actorId)->lockForUpdate()->first();
                $actor?->load('role');

                if (!$actor || $actor->status !== 'active' || $actor->role?->name !== 'admin') {
                    return ['error' => 'Bạn không có quyền thực hiện thao tác này.'];
                }

                $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
                $lockedUser->load('role');

                $isSelf = (int) $lockedUser->id === (int) $actor->id;
                $oldRoleId = (int) $lockedUser->role_id;
                $oldRoleName = $lockedUser->role?->name;
                $newRoleId = (int) $data['role_id'];
                $newRole = Role::query()->find($newRoleId);

                if (!$newRole || !in_array($newRole->name, self::ALLOWED_ROLES, true)) {
                    return ['error' => 'Vai trò được chọn không hợp lệ.'];
                }

                $roleChanged = $newRoleId !== $oldRoleId;
                $statusChanged = $data['status'] !== $lockedUser->status;
                $becameInactive = $lockedUser->status === 'active' && $data['status'] === 'inactive';

                // Self-protection: reject the entire request, no partial updates.
                if ($isSelf && $roleChanged) {
                    return ['error' => 'Bạn không thể tự thay đổi vai trò của mình.'];
                }

                if ($isSelf && $statusChanged && $data['status'] === 'inactive') {
                    return ['error' => 'Bạn không thể tự khóa tài khoản của mình.'];
                }

                // Last active admin protection.
                if (
                    $oldRoleName === 'admin'
                    && $lockedUser->status === 'active'
                    && ($data['status'] !== 'active' || $newRole->name !== 'admin')
                ) {
                    if (!$adminRole || $this->activeAdminCount($adminRole->id) <= 1) {
                        return ['error' => 'Hệ thống phải duy trì ít nhất một tài khoản Admin đang hoạt động.'];
                    }
                }

                $passwordChanged = !empty($data['password'])
                    && !Hash::check($data['password'], $lockedUser->password);

                if (!$passwordChanged) {
                    unset($data['password']);
                }

                $lockedUser->fill($data);

                $shouldRevokeCredentials = $becameInactive || $roleChanged || $passwordChanged;

                if ($shouldRevokeCredentials) {
                    $lockedUser->setRememberToken(Str::random(60));
                }

                $lockedUser->save();

                if ($shouldRevokeCredentials) {
                    $lockedUser->tokens()->delete();
                    $this->revokeDatabaseSessions($lockedUser->id, $isSelf ? session()->getId() : null);
                }

                return ['success' => 'Cập nhật người dùng thành công!'];
            });
        } catch (UniqueConstraintViolationException $e) {
            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->with('error', 'Email hoặc số điện thoại này đã được sử dụng.');
        } catch (QueryException $e) {
            if ($this->isUniqueViolation($e)) {
                return back()
                    ->withInput($request->except(['password', 'password_confirmation']))
                    ->with('error', 'Email hoặc số điện thoại này đã được sử dụng.');
            }

            Log::error('Unexpected database error during user operation.', [
                'operation' => 'update',
                'exception' => get_class($e),
                'sql_state' => $e->errorInfo[0] ?? null,
                'driver_code' => $e->errorInfo[1] ?? null,
            ]);

            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->with('error', 'Không thể cập nhật người dùng lúc này. Vui lòng thử lại.');
        }

        if (isset($result['error'])) {
            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->with('error', $result['error']);
        }

        return redirect()->route('admin.users.index')->with('success', $result['success']);
    }

    private function allowedRoles()
    {
        return Role::query()
            ->whereIn('name', self::ALLOWED_ROLES)
            ->orderBy('id')
            ->get()
            ->filter(fn (Role $role) => in_array($role->name, self::ALLOWED_ROLES, true))
            ->values();
    }

    private function activeAdminCount(int $adminRoleId): int
    {
        return User::query()
            ->where('role_id', $adminRoleId)
            ->where('status', 'active')
            ->count();
    }

    private function revokeDatabaseSessions(int $userId, ?string $exceptSessionId = null): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        $query = DB::table(config('session.table', 'sessions'))
            ->where('user_id', $userId);

        if ($exceptSessionId !== null) {
            $query->where('id', '!=', $exceptSessionId);
        }

        $query->delete();
    }

    private function isUniqueViolation(QueryException $e): bool
    {
        $sqlState = $e->errorInfo[0] ?? null;
        $driverCode = $e->errorInfo[1] ?? null;

        // MySQL/MariaDB duplicate entry only (do not treat SQLite code 19 broadly as unique).
        return $sqlState === '23000' && (int) $driverCode === 1062;
    }
}
