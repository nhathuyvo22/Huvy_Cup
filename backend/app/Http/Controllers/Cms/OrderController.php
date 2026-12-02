<?php

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
        $order->load(['user', 'deliveryStaff', 'orderItems.orderItemToppings', 'payment', 'orderStatusHistories.user']);
        $allowedNextStatuses = $this->getAllowedNextStatuses($order);

        return view('cms.orders.show', compact('order', 'allowedNextStatuses'));
    }

    public function updateStatus(Request $request, Order $order)
    {
        $data = $request->validate([
            'order_status' => 'required|in:pending,confirmed,preparing,ready_for_pickup,ready_for_delivery,assigned,delivering,completed,delivery_failed,cancelled',
            'payment_status' => 'required|in:unpaid,paid,refunded',
            'note' => 'nullable|string|max:255',
        ]);

        $oldStatus = $order->order_status;
        $newStatus = $data['order_status'];

        if ($newStatus !== $oldStatus) {
            $allowed = $this->getAllowedNextStatuses($order);
            if (!in_array($newStatus, $allowed, true)) {
                return back()->with('error', "Không thể chuyển trạng thái từ '{$oldStatus}' sang '{$newStatus}'!");
            }
        }

        DB::transaction(function () use ($order, $data, $oldStatus, $newStatus) {
            $order->update([
                'order_status' => $newStatus,
                'payment_status' => $data['payment_status'],
            ]);

            if ($newStatus !== $oldStatus) {
                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'user_id' => auth()->id() ?? 1,
                    'old_status' => $oldStatus,
                    'new_status' => $newStatus,
                    'note' => $data['note'] ?? null,
                ]);
            }
        });

        return back()->with('success', 'Cập nhật trạng thái đơn hàng thành công!');
    }

    private function getAllowedNextStatuses(Order $order): array
    {
        $isPickup = $order->delivery_method === 'pickup';

        return match ($order->order_status) {
            'pending' => ['confirmed', 'cancelled'],
            'confirmed' => ['preparing', 'cancelled'],
            'preparing' => $isPickup ? ['ready_for_pickup', 'cancelled'] : ['ready_for_delivery', 'cancelled'],
            'ready_for_pickup' => ['completed', 'cancelled'],
            'ready_for_delivery' => ['assigned', 'cancelled'],
            'assigned' => ['delivering', 'cancelled'],
            'delivering' => ['completed', 'delivery_failed'],
            'delivery_failed' => ['assigned', 'cancelled'],
            default => [],
        };
    }
}
