<?php

namespace App\Http\Requests\Admin;

use App\Models\Role;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends FormRequest
{
    public const ALLOWED_ROLES = [
        'admin',
        'barista',
        'delivery_staff',
        'customer',
    ];

    public function authorize(): bool
    {
        $actor = Auth::user();

        if (!($actor instanceof User) || $actor->status !== 'active') {
            return false;
        }

        $actor->loadMissing('role');

        return $actor->role?->name === 'admin';
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name'),
            'email' => is_string($this->input('email')) ? Str::lower(trim($this->input('email'))) : $this->input('email'),
            'phone' => $this->normalizePhone($this->input('phone')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $routeUser = $this->route('user');
        $userId = $routeUser instanceof User ? $routeUser->id : $routeUser;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^0[0-9]{9}$/', Rule::unique('users', 'phone')->ignore($userId)],
            'role_id' => [
                'required',
                'integer',
                Rule::exists('roles', 'id')->where(fn ($query) => $query->whereIn('name', self::ALLOWED_ROLES)),
                function (string $attribute, mixed $value, Closure $fail): void {
                    $role = Role::query()->find($value);
                    if (!$role || !in_array($role->name, self::ALLOWED_ROLES, true)) {
                        $fail('Vai trò được chọn không hợp lệ.');
                    }
                },
            ],
            'status' => ['required', 'string', Rule::in(['active', 'inactive'])],
            'password' => [
                'nullable',
                'string',
                'confirmed',
                Password::min(8),
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && strlen($value) > 72) {
                        $fail('Mật khẩu không được vượt quá 72 byte.');
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Vui lòng nhập họ tên.',
            'name.max' => 'Họ tên không được vượt quá 255 ký tự.',
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Email không đúng định dạng.',
            'email.max' => 'Email không được vượt quá 255 ký tự.',
            'email.unique' => 'Email này đã được sử dụng.',
            'phone.max' => 'Số điện thoại không được vượt quá 20 ký tự.',
            'phone.regex' => 'Số điện thoại không hợp lệ (hỗ trợ dạng 0xxxxxxxxx hoặc +84xxxxxxxxx).',
            'phone.unique' => 'Số điện thoại này đã được sử dụng.',
            'role_id.required' => 'Vui lòng chọn vai trò.',
            'role_id.integer' => 'Vai trò không hợp lệ.',
            'role_id.exists' => 'Vai trò không tồn tại hoặc không được phép sử dụng.',
            'status.required' => 'Vui lòng chọn trạng thái tài khoản.',
            'status.in' => 'Trạng thái tài khoản không hợp lệ.',
            'password.confirmed' => 'Xác nhận mật khẩu không khớp.',
            'password.min' => 'Mật khẩu phải có ít nhất 8 ký tự.',
        ];
    }

    private function normalizePhone(mixed $phone): mixed
    {
        if (!is_string($phone)) {
            return $phone;
        }

        $cleaned = preg_replace('/[\s\-\.]+/', '', trim($phone));
        if ($cleaned === '' || $cleaned === null) {
            return null;
        }

        if (str_starts_with($cleaned, '+84')) {
            $cleaned = '0' . substr($cleaned, 3);
        }

        return $cleaned;
    }
}
