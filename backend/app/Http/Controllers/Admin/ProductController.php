<?php

namespace App\\Http\\Controllers\\Admin;

use App\\Http\\Controllers\\Controller;
use App\\Models\\CartItem;
use App\\Models\\Category;
use App\\Models\\OrderItem;
use App\\Models\\Product;
use App\\Models\\ProductSize;
use App\\Models\\ProductTopping;
use App\\Models\\Size;
use Illuminate\\Http\\Request;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\File;
use Illuminate\\Support\\Str;
use Illuminate\\Validation\\Rule;
use Throwable;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::query()
            ->with([
                'category',
                'productSizes' => fn ($query) => $query->where('status', 'active')->with('size'),
            ])
            ->latest()
            ->paginate(10);

        return view('admin.products.index', compact('products'));
    }

    public function create()
    {
        return view('admin.products.form', [
            'product' => new Product(),
            'categories' => Category::where('status', 'active')->orderBy('name')->get(),
            'sizes' => Size::orderBy('name')->get(),
            'sizePrices' => [],
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validatedProductData($request);
        $sizes = $data['sizes'];
        unset($data['sizes']);

        if ($request->hasFile('image')) {
            $data['image'] = $this->storeProductImage($request);
        }

        try {
            DB::transaction(function () use (&$product, $data, $sizes) {
                $product = Product::create($data);
                $this->syncProductSizes($product, $sizes);
            });
        } catch (Throwable $exception) {
            $this->deleteProductImage($data['image'] ?? null);
            throw $exception;
        }

        return redirect()->route('admin.products.index')
            ->with('success', 'Thêm thức uống thành công!');
    }

    public function edit(Product $product)
    {
        return view('admin.products.form', [
            'product' => $product,
            'categories' => Category::query()->orderBy('name')->get(),
            'sizes' => Size::query()->orderBy('name')->get(),
            'sizePrices' => $product->productSizes()
                ->where('status', 'active')
                ->pluck('price', 'size_id')
                ->toArray(),
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validatedProductData($request);
        $sizes = $data['sizes'];
        unset($data['sizes']);

        $oldImage = $product->image;
        if ($request->hasFile('image')) {
            $data['image'] = $this->storeProductImage($request);
        }

        try {
            DB::transaction(function () use ($product, $data, $sizes) {
                // Khóa bản ghi để tránh hai request cùng cập nhật cấu hình Size.
                $lockedProduct = Product::query()->lockForUpdate()->findOrFail($product->id);
                $lockedProduct->update($data);
                $this->syncProductSizes($lockedProduct, $sizes);
            });
        } catch (Throwable $exception) {
            if (isset($data['image'])) {
                $this->deleteProductImage($data['image']);
            }
            throw $exception;
        }

        if (isset($data['image']) && $oldImage !== $data['image']) {
            $this->deleteProductImage($oldImage);
        }

        return redirect()->route('admin.products.index')
            ->with('success', 'Cập nhật thức uống thành công!');
    }

    public function destroy(Product $product)
    {
        // OrderItem lưu snapshot tên Size, tên sản phẩm và giá.
        // Không xóa Product đã xuất hiện trong đơn hàng để giữ liên kết kiểm tra lịch sử.
        if (OrderItem::where('product_id', $product->id)->exists()) {
            return back()->with(
                'error',
                'Sản phẩm đã phát sinh đơn hàng. Hãy chuyển trạng thái sang Ngừng bán thay vì xóa.'
            );
        }

        // CartItem có FK restrictOnDelete, vì vậy không xóa sản phẩm đang có trong giỏ hàng.
        if (CartItem::where('product_id', $product->id)->exists()) {
            return back()->with(
                'error',
                'Sản phẩm đang nằm trong giỏ hàng. Vui lòng xử lý giỏ hàng trước khi xóa.'
            );
        }

        DB::transaction(function () use ($product) {
            // Các FK product_sizes và product_toppings đều restrictOnDelete.
            ProductSize::where('product_id', $product->id)->delete();
            ProductTopping::where('product_id', $product->id)->delete();
            $product->delete();
        });

        $this->deleteProductImage($product->image);

        return redirect()->route('admin.products.index')
            ->with('success', 'Đã xóa thức uống!');
    }

    /**
     * Validate dữ liệu sản phẩm và các Size đi kèm.
     */
    private function validatedProductData(Request $request): array
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);

        return $request->validate([
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->where(fn ($query) => $query->where('status', 'active')),
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'sizes' => ['required', 'array', 'min:1'],
            'sizes.*.size_id' => ['required', 'integer', 'distinct', 'exists:sizes,id'],
            'sizes.*.price' => ['required', 'integer', 'gt:0'],
        ], [
            'category_id.exists' => 'Danh mục không tồn tại hoặc đã ngừng hoạt động.',
            'sizes.required' => 'Sản phẩm phải có ít nhất một Size.',
            'sizes.min' => 'Sản phẩm phải có ít nhất một Size.',
            'sizes.*.size_id.distinct' => 'Không được chọn trùng Size.',
            'sizes.*.price.gt' => 'Giá của Size phải lớn hơn 0.',
            'image.mimes' => 'Ảnh phải có định dạng JPG, JPEG, PNG hoặc WEBP.',
        ]);
    }

    /**
     * Cập nhật pivot theo kiểu lưu trạng thái thay vì detach.
     * Giữ nguyên ID bản ghi product_sizes và tránh mất dấu cấu hình cũ.
     */
    private function syncProductSizes(Product $product, array $sizes): void
    {
        $selectedSizeIds = [];

        foreach ($sizes as $size) {
            $sizeId = (int) $size['size_id'];
            $selectedSizeIds[] = $sizeId;

            ProductSize::updateOrCreate(
                ['product_id' => $product->id, 'size_id' => $sizeId],
                ['price' => (int) $size['price'], 'status' => 'active']
            );
        }

        ProductSize::query()
            ->where('product_id', $product->id)
            ->whereNotIn('size_id', $selectedSizeIds)
            ->update(['status' => 'inactive']);
    }

    /**
     * Lưu ảnh bằng tên ngẫu nhiên, không sử dụng tên file do người dùng gửi lên.
     * Đường dẫn uploads/products được giữ tương thích với các ảnh hiện có.
     */
    private function storeProductImage(Request $request): string
    {
        $directory = public_path('uploads/products');
        File::ensureDirectoryExists($directory);

        $file = $request->file('image');
        $filename = Str::uuid()->toString() . '.' . $file->extension();
        $file->move($directory, $filename);

        return 'uploads/products/' . $filename;
    }

    /**
     * Chỉ xóa file thuộc thư mục ảnh sản phẩm của ứng dụng.
     */
    private function deleteProductImage(?string $path): void
    {
        if (! $path || ! str_starts_with($path, 'uploads/products/')) {
            return;
        }

        $fullPath = public_path($path);
        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }
    }
}
