<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $note = $this->input('note');
        $iceLevel = $this->input('ice_level', config('huvy_cup.default_ice_level', 100));
        if ($iceLevel === 'normal') {
            $iceLevel = 100;
        }

        $this->merge([
            'sugar_level' => $this->input('sugar_level', config('huvy_cup.default_sugar_level', 100)),
            'ice_level' => is_numeric($iceLevel) ? (int) $iceLevel : $iceLevel,
            'note' => is_string($note) ? (trim($note) === '' ? null : trim($note)) : $note,
            'toppings' => $this->input('toppings', []),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxQty = (int) config('huvy_cup.cart.max_item_quantity', 20);
        $maxNote = (int) config('huvy_cup.cart.max_note_length', 255);
        $sugarLevels = config('huvy_cup.sugar_levels', [0, 30, 50, 70, 100]);
        $iceLevels = config('huvy_cup.ice_levels', [0, 30, 50, 70, 100]);
        $maxQtyPerTopping = (int) config('huvy_cup.topping.max_quantity_per_topping', 2);

        return [
            'product_id' => ['required', 'integer', 'min:1'],
            'size_id' => ['required', 'integer', 'min:1'],
            'quantity' => ['required', 'integer', 'min:1', "max:{$maxQty}"],
            'sugar_level' => ['required', 'integer', Rule::in($sugarLevels)],
            'ice_level' => ['required', 'integer', Rule::in($iceLevels)],
            'note' => ['nullable', 'string', "max:{$maxNote}"],
            'toppings' => ['nullable', 'array'],
            'toppings.*.topping_id' => ['required', 'integer', 'min:1'],
            'toppings.*.quantity' => ['required', 'integer', 'min:1', "max:{$maxQtyPerTopping}"],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'product_id.required' => 'Vui lòng chọn sản phẩm.',
            'size_id.required' => 'Vui lòng chọn kích thước.',
            'quantity.required' => 'Vui lòng nhập số lượng.',
            'quantity.min' => 'Số lượng tối thiểu là 1.',
            'quantity.max' => 'Số lượng mỗi dòng vượt quá giới hạn cho phép.',
            'sugar_level.in' => 'Mức đường không hợp lệ.',
            'ice_level.in' => 'Mức đá không hợp lệ.',
            'note.max' => 'Ghi chú không được vượt quá :max ký tự.',
            'toppings.*.topping_id.required' => 'Thiếu thông tin topping.',
            'toppings.*.quantity.required' => 'Thiếu số lượng topping.',
            'toppings.*.quantity.min' => 'Số lượng mỗi loại topping tối thiểu là 1.',
            'toppings.*.quantity.max' => 'Số lượng mỗi loại topping vượt quá giới hạn.',
        ];
    }
}
