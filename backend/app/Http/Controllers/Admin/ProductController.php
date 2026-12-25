<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Size;
use App\Models\Topping;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::with([
            'category',
            'productSizes' => fn ($q) => $q->where('status', 'active')->with('size'),
        ])->latest()->paginate(10);

        return view('admin.products.index', compact('products'));
    }

    public function create()
    {
        $categories = Category::where('status', 'active')->get();
        $sizes = Size::all();
        $toppings = Topping::orderBy('name')->get();

        return view('admin.products.form', [
            'product' => new Product(),
            'categories' => $categories,
            'sizes' => $sizes,
            'toppings' => $toppings,
            'sizePrices' => [],
            'selectedToppingIds' => [],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:active,inactive',
            'image' => 'nullable|image|max:2048',
            'sizes' => 'required|array|min:1',
            'sizes.*.size_id' => 'required|integer|distinct|exists:sizes,id',
            'sizes.*.price' => 'required|numeric|gt:0',
            'toppings' => 'nullable|array',
            'toppings.*' => 'integer|distinct|exists:toppings,id',
        ]);

        $sizes = $data['sizes'];
        $toppingIds = $data['toppings'] ?? [];
        unset($data['sizes'], $data['toppings']);

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('uploads/products'), $filename);
            $data['image'] = 'uploads/products/' . $filename;
        }

        DB::transaction(function () use ($data, $sizes, $toppingIds) {
            $product = Product::create($data);
            $this->syncProductSizes($product, $sizes);
            $product->toppings()->sync($toppingIds);
        });

        return redirect()->route('admin.products.index')->with('success', 'Thêm đồ uống thành công!');
    }

    public function edit(Product $product)
    {
        $categories = Category::all();
        $sizes = Size::all();
        $toppings = Topping::orderBy('name')->get();
        $sizePrices = $product->productSizes()
            ->where('status', 'active')
            ->pluck('price', 'size_id')
            ->toArray();
        $selectedToppingIds = $product->toppings()->pluck('toppings.id')->all();

        return view('admin.products.form', compact('product', 'categories', 'sizes', 'toppings', 'sizePrices', 'selectedToppingIds'));
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:active,inactive',
            'image' => 'nullable|image|max:2048',
            'sizes' => 'required|array|min:1',
            'sizes.*.size_id' => 'required|integer|distinct|exists:sizes,id',
            'sizes.*.price' => 'required|numeric|gt:0',
            'toppings' => 'nullable|array',
            'toppings.*' => 'integer|distinct|exists:toppings,id',
        ]);

        $sizes = $data['sizes'];
        $toppingIds = $data['toppings'] ?? [];
        unset($data['sizes'], $data['toppings']);

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('uploads/products'), $filename);
            $data['image'] = 'uploads/products/' . $filename;
        }

        DB::transaction(function () use ($product, $data, $sizes, $toppingIds) {
            $product->update($data);
            $this->syncProductSizes($product, $sizes);
            $product->toppings()->sync($toppingIds);
        });

        return redirect()->route('admin.products.index')
            ->with('success', 'Cập nhật đồ uống thành công!');
    }

    public function destroy(Product $product)
    {
        try {
            $product->delete();
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) === '23000') {
                return back()->with('error', 'Không thể xóa đồ uống đang được tham chiếu (giỏ hàng, size, topping hoặc đơn hàng). Vui lòng chuyển sang Ngừng bán!');
            }

            throw $e;
        }

        return redirect()->route('admin.products.index')->with('success', 'Đã xóa đồ uống!');
    }

    private function syncProductSizes(Product $product, array $sizes): void
    {
        $syncData = [];

        foreach ($sizes as $size) {
            $syncData[$size['size_id']] = [
                'price' => $size['price'],
                'status' => 'active',
            ];
        }

        $product->sizes()->sync($syncData);
    }
}
