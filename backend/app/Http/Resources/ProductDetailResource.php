<?php

namespace App\Http\Resources;

use App\Support\ImageUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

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
            'image' => ImageUrl::resolve($this->image),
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
                        'image' => ImageUrl::resolve($topping->image),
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
            'sugar_levels' => config('huvy_cup.sugar_levels', [0, 30, 50, 70, 100]),
            'ice_levels' => config('huvy_cup.ice_levels', [0, 30, 50, 70, 100]),
            'default_sugar_level' => (int) config('huvy_cup.default_sugar_level', 100),
            'default_ice_level' => (int) config('huvy_cup.default_ice_level', 100),
            'topping_limits' => [
                'max_types' => (int) config('huvy_cup.topping.max_types', 5),
                'max_quantity_per_topping' => (int) config('huvy_cup.topping.max_quantity_per_topping', 2),
                'max_total_portions' => (int) config('huvy_cup.topping.max_total_portions', 6),
            ],
        ];
    }
}
