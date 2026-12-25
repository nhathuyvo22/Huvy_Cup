<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Size;
use Illuminate\Http\Request;

class SizeController extends Controller
{
    public function index()
    {
        $sizes = Size::latest()->paginate(10);
        return view('admin.sizes.index', compact('sizes'));
    }

    public function create()
    {
        return view('admin.sizes.form', ['size' => new Size()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:50',
            'description' => 'nullable|string|max:255',
        ]);

        Size::create($data);

        return redirect()->route('admin.sizes.index')->with('success', 'Thêm size thành công!');
    }

    public function edit(Size $size)
    {
        return view('admin.sizes.form', compact('size'));
    }

    public function update(Request $request, Size $size)
    {
        $data = $request->validate([
            'name' => 'required|string|max:50',
            'description' => 'nullable|string|max:255',
        ]);

        $size->update($data);

        return redirect()->route('admin.sizes.index')->with('success', 'Cập nhật size thành công!');
    }

    public function destroy(Size $size)
    {
        try {
            $size->delete();
        } catch (\Illuminate\Database\QueryException $e) {
            if (($e->errorInfo[0] ?? null) === '23000') {
                return back()->with('error', 'Không thể xóa size đang được sử dụng bởi sản phẩm hoặc giỏ hàng!');
            }

            throw $e;
        }

        return redirect()->route('admin.sizes.index')->with('success', 'Đã xóa size!');
    }
}
