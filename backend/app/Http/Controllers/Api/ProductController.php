<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductDetailResource;
use App\Models\Product;
use App\Services\ToppingConflictService;

class ProductController extends Controller
{
    public function __construct(
        private readonly ToppingConflictService $toppingConflictService
    ) {}

    /**
     * Lấy chi tiết sản phẩm đang hoạt động kèm Size, Topping tương thích và quy tắc xung đột.
     */
    public function show(int $id)
    {
        $product = Product::query()
            ->where('status', 'active')
            ->with([
                'category:id,name',
                'sizes' => function ($query) {
                    $query->wherePivot('status', 'active')
                        ->orderBy('sizes.id');
                },
                'toppings' => function ($query) {
                    $query->where('toppings.status', 'active')
                        ->orderBy('toppings.id');
                },
            ])
            ->find($id);

        if (! $product) {
            return response()->json([
                'message' => 'Không tìm thấy sản phẩm.',
            ], 404);
        }

        $toppingIds = $product->toppings->pluck('id')->all();
        $conflicts = $this->toppingConflictService->getRulesForToppings($toppingIds);

        return new ProductDetailResource($product, $conflicts);
    }
}
