<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductDetailResource;
use App\Http\Resources\ProductListResource;
use App\Models\Product;
use App\Services\ToppingConflictService;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    private const DEFAULT_PER_PAGE = 12;
    private const MAX_PER_PAGE = 50;

    public function __construct(
        private readonly ToppingConflictService $toppingConflictService
    ) {}

    /**
     * Lấy danh sách sản phẩm khả dụng (active, category active, có ít nhất 1 size active).
     */
    public function index(Request $request)
    {
        $perPage = (int) $request->integer('per_page', self::DEFAULT_PER_PAGE);
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));

        $query = Product::query()
            ->where('status', 'active')
            ->whereHas('category', fn ($q) => $q->where('status', 'active'))
            ->whereHas('sizes', fn ($q) => $q->where('product_sizes.status', 'active'))
            ->with([
                'category:id,name',
                'sizes' => fn ($q) => $q->wherePivot('status', 'active')->orderBy('sizes.id'),
            ]);

        if ($request->filled('category_id')) {
            $categoryId = (int) $request->query('category_id');
            $query->where('category_id', $categoryId);
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            if ($search !== '') {
                $query->where('name', 'like', '%' . $search . '%');
            }
        }

        $products = $query->orderByDesc('id')->paginate($perPage);

        return ProductListResource::collection($products);
    }

    /**
     * Lấy chi tiết sản phẩm đang hoạt động kèm Size, Topping tương thích và quy tắc xung đột.
     */
    public function show(int $id)
    {
        $product = Product::query()
            ->where('status', 'active')
            ->whereHas('category', fn ($q) => $q->where('status', 'active'))
            ->whereHas('sizes', fn ($q) => $q->where('product_sizes.status', 'active'))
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
