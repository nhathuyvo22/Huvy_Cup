<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Topping;
use Illuminate\Http\Request;

class ToppingController extends Controller
{
    public function index()
    {
        $toppings = Topping::latest()->paginate(10);
        return view('admin.toppings.index', compact('toppings'));
    }

    public function create()
    {
        return view('admin.toppings.form', ['topping' => new Topping()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'status' => 'required|in:active,inactive',
        ]);

        Topping::create($data);

        return redirect()->route('admin.toppings.index')->with('success', 'Thêm topping thành công!');
    }

    public function edit(Topping $topping)
    {
        return view('admin.toppings.form', compact('topping'));
    }

    public function update(Request $request, Topping $topping)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'status' => 'required|in:active,inactive',
        ]);

        $topping->update($data);

        return redirect()->route('admin.toppings.index')->with('success', 'Cập nhật topping thành công!');
    }

    public function destroy(Topping $topping)
    {
        try {
            $topping->delete();
        } catch (\Illuminate\Database\QueryException $e) {
            if (($e->errorInfo[0] ?? null) === '23000') {
                return back()->with('error', 'Không thể xóa topping đang được tham chiếu (sản phẩm, xung đột, giỏ hàng hoặc đơn hàng). Vui lòng chuyển sang Ngừng bán!');
            }

            throw $e;
        }

        return redirect()->route('admin.toppings.index')->with('success', 'Đã xóa topping!');
    }
}
