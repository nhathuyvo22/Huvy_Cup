<?php

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Models\Size;
use Illuminate\Http\Request;

class SizeController extends Controller
{
    public function index()
    {
        $sizes = Size::latest()->paginate(10);
        return view('cms.sizes.index', compact('sizes'));
    }

    public function create()
    {
        return view('cms.sizes.form', ['size' => new Size()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:50',
            'description' => 'nullable|string|max:255',
        ]);

        Size::unguard();
        Size::create($data);

        return redirect()->route('cms.sizes.index')->with('success', 'Thêm size thành công!');
    }

    public function edit(Size $size)
    {
        return view('cms.sizes.form', compact('size'));
    }

    public function update(Request $request, Size $size)
    {
        $data = $request->validate([
            'name' => 'required|string|max:50',
            'description' => 'nullable|string|max:255',
        ]);

        Size::unguard();
        $size->update($data);

        return redirect()->route('cms.sizes.index')->with('success', 'Cập nhật size thành công!');
    }

    public function destroy(Size $size)
    {
        $size->delete();
        return redirect()->route('cms.sizes.index')->with('success', 'Đã xóa size!');
    }
}
