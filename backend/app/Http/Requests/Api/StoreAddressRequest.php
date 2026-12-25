<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class StoreAddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'recipient_name' => is_string($this->input('recipient_name')) ? trim($this->input('recipient_name')) : $this->input('recipient_name'),
            'phone' => $this->normalizePhone($this->input('phone')),
            'label' => is_string($this->input('label')) ? (trim($this->input('label')) === '' ? null : trim($this->input('label'))) : $this->input('label'),
            'address' => is_string($this->input('address')) ? trim($this->input('address')) : $this->input('address'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'recipient_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^0[0-9]{9}$/'],
            'label' => ['nullable', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:500'],
            'is_default' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'recipient_name.required' => 'Vui lòng nhập tên người nhận.',
            'phone.required' => 'Vui lòng nhập số điện thoại người nhận.',
            'phone.regex' => 'Số điện thoại không hợp lệ (hỗ trợ dạng 0xxxxxxxxx hoặc +84xxxxxxxxx).',
            'address.required' => 'Vui lòng nhập địa chỉ giao hàng.',
        ];
    }

    private function normalizePhone(mixed $phone): mixed
    {
        if (! is_string($phone)) {
            return $phone;
        }

        $cleaned = preg_replace('/[\s\-\.]+/', '', trim($phone));
        if ($cleaned === null || $cleaned === '') {
            return null;
        }

        if (str_starts_with($cleaned, '+84')) {
            $cleaned = '0' . substr($cleaned, 3);
        }

        return $cleaned;
    }
}
