<?php

namespace App\\Http\\Controllers\\Admin;

use App\\Http\\Controllers\\Controller;
use App\\Models\\Size;
use Illuminate\\Http\\Request;
use Illuminate\\Validation\\Rule;

class SizeController extends Controller
{
    public function index()
    {
        $sizes = Size::query()
            ->withCount('productSizes')
            ->latest()
            ->paginate(10);

        return view('admin.sizes.index', compact('sizes'));
    }

    public function create()
    {
        return view('admin.sizes.form', ['size' => new Size()]);
    }

    public function store(Request $request)
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('sizes', 'name')],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        Size::create($data);

        return redirect()->route('admin.sizes.index')
            ->with('success', 'Thêm size thành công!');
    }

    public function edit(Size $size)
    {
        return view('admin.sizes.form', compact('size'));
    }

    public function update(Request $request, Size $size)
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);

        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:50',
                Rule::unique('sizes', 'name')->ignore($size->id),
            ],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $size->update($data);

        return redirect()->route('admin.sizes.index')
            ->with('success', 'Cập nhật size thành công!');
    }

    public function destroy(Size $size)
    {
        // Không xóa Size đang nằm trong cấu hình sản phẩm hoặc giỏ hàng.
        if ($size->productSizes()->exists() || $size->cartItems()->exists()) {
            return back()->with(
                'error',
                'Không thể xóa Size đang được sử dụng. Hãy ngừng sử dụng thay vì xóa dữ liệu.'
            );
        }

        $size->delete();

        return redirect()->route('admin.sizes.index')
            ->with('success', 'Đã xóa size!');
    }
}
