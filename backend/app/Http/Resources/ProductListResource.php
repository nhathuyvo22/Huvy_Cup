<?php

namespace App\Http\Resources;

use App\Support\ImageUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductListResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $prices = $this->whenLoaded('sizes', function () {
            return $this->sizes->pluck('pivot.price')->map(fn ($price) => (int) $price);
        }, collect());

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
            'min_price' => $prices->isNotEmpty() ? (int) $prices->min() : null,
            'max_price' => $prices->isNotEmpty() ? (int) $prices->max() : null,
        ];
    }
}
