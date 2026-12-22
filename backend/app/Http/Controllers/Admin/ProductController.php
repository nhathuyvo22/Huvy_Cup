<?php

namespace App\Http\Controllers\Admin;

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
            'productSizes' => fn($q) => $q->where('status', 'active')->with('size'),
        ])->latest()->paginate(10);

        return view('admin.products.index', compact('products'));
    }

    public function create()
    {
        $categories = Category::where('status', 'active')->get();
        $sizes = Size::all();
        return view('admin.products.form', [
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

            // Bắt buộc sản phẩm phải có ít nhất một Size
            'sizes' => 'required|array|min:1',

            // Mỗi dòng phải chọn Size hợp lềEvà không được trùng
            'sizes.*.size_id' => 'required|integer|distinct|exists:sizes,id',

            // Giá của từng Size phải lớn hơn 0
            'sizes.*.price' => 'required|numeric|gt:0',
        ]);
        // Tách danh sách Size ra khỏi dữ liệu sản phẩm
        $sizes = $data['sizes'];

        // Loại bềEsizes đềEtránh truyền vào Product::create() hoặc update()
        unset($data['sizes']);
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('uploads/products'), $filename);
            $data['image'] = 'uploads/products/' . $filename;
        }

        DB::transaction(function () use ($data, $sizes) {
            $product = Product::create($data);

            // Đồng bềEdanh sách Size và giá
            $this->syncProductSizes($product, $sizes);
        });
        return redirect()->route('admin.products.index')->with('success', 'Thêm đềEuống thành công!');
    }

    public function edit(Product $product)
    {
        $categories = Category::all();
        $sizes = Size::all();
        $sizePrices = $product->productSizes()
            ->where('status', 'active')
            ->pluck('price', 'size_id')
            ->toArray();

        return view('admin.products.form', compact('product', 'categories', 'sizes', 'sizePrices'));
    }


    public function update(Request $request, Product $product)
    {
        $data = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:active,inactive',
            'image' => 'nullable|image|max:2048',

            // Bắt buộc có ít nhất một Size
            'sizes' => 'required|array|min:1',

            // Size phải tồn tại và không được trùng
            'sizes.*.size_id' => 'required|integer|distinct|exists:sizes,id',

            // Giá phải lớn hơn 0
            'sizes.*.price' => 'required|numeric|gt:0',
        ]);

        // Tách Size khỏi dữ liệu sản phẩm
        $sizes = $data['sizes'];
        unset($data['sizes']);

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('uploads/products'), $filename);
            $data['image'] = 'uploads/products/' . $filename;
        }

        DB::transaction(function () use ($product, $data, $sizes) {
            // Cập nhật thông tin sản phẩm
            $product->update($data);

            // Đồng bềEdanh sách Size và giá mới
            $this->syncProductSizes($product, $sizes);
        });

        return redirect()->route('admin.products.index')
            ->with('success', 'Cập nhật đềEuống thành công!');
    }


    public function destroy(Product $product)
    {
        $product->delete();
        return redirect()->route('admin.products.index')->with('success', 'Đã xóa đềEuống!');
    }

    /**
     * Đồng bềEdanh sách Size và giá của sản phẩm.
     */
    private function syncProductSizes(Product $product, array $sizes): void
    {
        $syncData = [];

        foreach ($sizes as $size) {
            $syncData[$size['size_id']] = [
                'price' => $size['price'],
                'status' => 'active',
            ];
        }

        // Thêm, cập nhật và loại bềEcác Size không còn được chọn
        $product->sizes()->sync($syncData);
    }
}
