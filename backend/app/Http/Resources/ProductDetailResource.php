<?php

namespace App\\Http\\Resources;

use Illuminate\\Http\\Request;
use Illuminate\\Http\\Resources\\Json\\JsonResource;
use Illuminate\\Support\\Collection;

class ProductDetailResource extends JsonResource
{
    public function __construct(
        $resource,
        private readonly ?Collection $toppingConflicts = null
    ) {
        parent::__construct($resource);
    }

    /**
     * Chuyển dữ liệu chi tiết sản phẩm thành JSON.
     */
    public function toArray(Request $request): array
    {
        $conflicts = $this->toppingConflicts ?? collect();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            // Product đang lưu ảnh tại public/uploads/products.
            'image' => $this->image ? asset($this->image) : null,
            'category' => $this->whenLoaded('category', function () {
                return [
                    'id' => $this->category->id,
                    'name' => $this->category->name,
                ];
            }),
            'sizes' => $this->whenLoaded('sizes', function () {
                return $this->sizes->map(function ($size) {
                    return [
                        'id' => $size->id,
                        'name' => $size->name,
                        'price' => (int) $size->pivot->price,
                    ];
                })->values();
            }),
            'toppings' => $this->whenLoaded('toppings', function () {
                return $this->toppings->map(function ($topping) {
                    return [
                        'id' => $topping->id,
                        'name' => $topping->name,
                        'price' => (int) $topping->price,
                        'image' => $topping->image ? asset('storage/' . $topping->image) : null,
                    ];
                })->values();
            }),
            'topping_conflicts' => $conflicts->map(function ($conflict) {
                return [
                    'id' => $conflict->id,
                    'topping_id' => $conflict->topping_id,
                    'conflicting_topping_id' => $conflict->conflicting_topping_id,
                    'type' => $conflict->type,
                    'reason' => $conflict->reason,
                ];
            })->values(),
        ];
    }
}
