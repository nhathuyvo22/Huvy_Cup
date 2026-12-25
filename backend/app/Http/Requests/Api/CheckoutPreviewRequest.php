<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutPreviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $paymentMethods = config('huvy_cup.payment_methods', ['cash', 'banking']);

        return [
            'delivery_method' => ['required', 'string', Rule::in(['pickup', 'delivery'])],
            'address_id' => ['nullable', 'integer', 'min:1'],
            'receiver_name' => ['nullable', 'string', 'max:255'],
            'receiver_phone' => ['nullable', 'string', 'max:20'],
            'payment_method' => ['required', 'string', Rule::in($paymentMethods)],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'delivery_method.required' => 'Vui lòng chọn phương thức nhận hàng.',
            'delivery_method.in' => 'Phương thức nhận hàng không hợp lệ.',
            'payment_method.required' => 'Vui lòng chọn phương thức thanh toán.',
            'payment_method.in' => 'Phương thức thanh toán chưa được hỗ trợ.',
        ];
    }
}
