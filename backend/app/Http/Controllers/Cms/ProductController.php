<?php

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\Size;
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

        return view('cms.products.index', compact('products'));
    }

    public function create()
    {
        $categories = Category::where('status', 'active')->get();
        $sizes = Size::all();
        return view('cms.products.form', [
            'product' => new Product(),
            'categories' => $categories,
            'sizes' => $sizes,
            'sizePrices' => [],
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
            'sizes' => 'nullable|array',
            'sizes.*' => 'nullable|numeric|gt:0',
        ]);

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('uploads/products'), $filename);
            $data['image'] = 'uploads/products/' . $filename;
        }

        DB::transaction(function () use ($data, $request) {
            $product = Product::create($data);
            $this->syncProductSizes($product, $request->input('sizes', []));
        });

        return redirect()->route('cms.products.index')->with('success', 'Thêm đồ uống thành công!');
    }

    public function edit(Product $product)
    {
        $categories = Category::all();
        $sizes = Size::all();
        $sizePrices = $product->productSizes()
            ->where('status', 'active')
            ->pluck('price', 'size_id')
            ->toArray();

        return view('cms.products.form', compact('product', 'categories', 'sizes', 'sizePrices'));
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:active,inactive',
            'image' => 'nullable|image|max:2048',
            'sizes' => 'nullable|array',
            'sizes.*' => 'nullable|numeric|gt:0',
        ]);

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('uploads/products'), $filename);
            $data['image'] = 'uploads/products/' . $filename;
        }

        DB::transaction(function () use ($product, $data, $request) {
            $product->update($data);
            $this->syncProductSizes($product, $request->input('sizes', []));
        });

        return redirect()->route('cms.products.index')->with('success', 'Cập nhật đồ uống thành công!');
    }

    public function destroy(Product $product)
    {
        $product->delete();
        return redirect()->route('cms.products.index')->with('success', 'Đã xóa đồ uống!');
    }

    private function syncProductSizes(Product $product, array $sizes): void
    {
        foreach ($sizes as $sizeId => $price) {
            if ($price !== null && $price !== '') {
                ProductSize::updateOrCreate(
                    ['product_id' => $product->id, 'size_id' => $sizeId],
                    ['price' => $price, 'status' => 'active']
                );
            } else {
                ProductSize::where('product_id', $product->id)
                    ->where('size_id', $sizeId)
                    ->update(['status' => 'inactive']);
            }
        }
    }
}
