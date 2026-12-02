<?php

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with('user')->latest();
        if ($request->filled('status')) {
            $query->where('order_status', $request->status);
        }
        $orders = $query->paginate(10);
        return view('cms.orders.index', compact('orders'));
    }

    public function show(Order $order)
    {
        $order->load(['user', 'deliveryStaff', 'orderItems.toppings', 'payment']);
        return view('cms.orders.show', compact('order'));
    }

    public function updateStatus(Request $request, Order $order)
    {
        $data = $request->validate([
            'order_status' => 'required|in:pending,preparing,delivering,completed,cancelled',
            'payment_status' => 'required|in:unpaid,paid,refunded',
        ]);

        Order::unguard();
        $order->update($data);

        return back()->with('success', 'Cập nhật trạng thái đơn hàng thành công!');
    }
}
