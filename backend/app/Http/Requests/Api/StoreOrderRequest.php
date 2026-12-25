<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

class StoreOrderRequest extends CheckoutPreviewRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'expected_total_amount' => ['required', 'integer', 'min:0'],
            'checkout_token' => ['required', 'string'],
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'expected_total_amount.required' => 'Thiếu tổng tiền dự kiến.',
            'expected_total_amount.integer' => 'Tổng tiền dự kiến phải là số nguyên VNĐ.',
            'checkout_token.required' => 'Thiếu checkout_token. Vui lòng xem lại đơn hàng trước khi đặt.',
        ]);
    }
}
