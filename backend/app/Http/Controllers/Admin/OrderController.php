<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    private const BARISTA_ALLOWED_STATUSES = ['confirmed', 'preparing', 'ready_for_pickup', 'ready_for_delivery'];

    public function index(Request $request)
    {
        $user = User::with('role')->findOrFail(Auth::id());
        $role = $user->role->name ?? '';

        $query = Order::with('user')->latest();

        if ($role === 'delivery_staff') {
            $query->where('delivery_staff_id', $user->id);
        } elseif ($role === 'barista') {
            $query->whereIn('order_status', self::BARISTA_ALLOWED_STATUSES);
        }

        if ($request->filled('status')) {
            $query->where('order_status', $request->status);
        }

        $orders = $query->paginate(10);
        return view('admin.orders.index', compact('orders'));
    }

    public function show(Order $order)
    {
        $user = User::with('role')->findOrFail(Auth::id());
        $role = $user->role->name ?? '';

        if ($role === 'delivery_staff' && $order->delivery_staff_id !== $user->id) {
            abort(403, 'Bạn không có quyền xem đơn hàng này!');
        }
        if ($role === 'barista' && !in_array($order->order_status, self::BARISTA_ALLOWED_STATUSES, true)) {
            abort(403, 'Bạn không có quyền xem đơn hàng này!');
        }

        $order->load([
            'user',
            'deliveryStaff',
            'orderItems.orderItemToppings',
            'payment',
            'orderStatusHistories' => fn ($q) => $q->with('user')->orderByDesc('created_at'),
        ]);

        $allowedNextStatuses = $this->getAllowedNextStatusesForRole($order, $role);
        $deliveryStaffs = $role === 'admin'
            ? User::whereHas('role', fn ($q) => $q->where('name', 'delivery_staff'))->get()
            : collect();

        return view('admin.orders.show', compact('order', 'allowedNextStatuses', 'deliveryStaffs'));
    }

    public function updateStatus(Request $request, Order $order)
    {
        $user = User::with('role')->findOrFail(Auth::id());
        $role = $user->role->name ?? '';

        if ($role === 'delivery_staff' && $order->delivery_staff_id !== $user->id) {
            abort(403, 'Bạn không có quyền cập nhật đơn hàng này!');
        }
        if ($role === 'barista' && !in_array($order->order_status, self::BARISTA_ALLOWED_STATUSES, true)) {
            abort(403, 'Bạn không có quyền cập nhật đơn hàng này!');
        }

        $data = $request->validate([
            'order_status' => 'required|in:pending,confirmed,preparing,ready_for_pickup,ready_for_delivery,assigned,delivering,completed,delivery_failed,cancelled',
            'payment_status' => 'nullable|in:unpaid,paid,refunded',
            'delivery_staff_id' => 'required_if:order_status,assigned|nullable|exists:users,id',
            'note' => 'nullable|string|max:255',
        ]);

        $oldStatus = $order->order_status;
        $newStatus = $data['order_status'];

        if ($newStatus !== $oldStatus) {
            $allowed = $this->getAllowedNextStatusesForRole($order, $role);
            if (!in_array($newStatus, $allowed, true)) {
                return back()->with('error', "Bạn không có quyền hoặc không thềEchuyển trạng thái từ '{$oldStatus}' sang '{$newStatus}'!");
            }
        }

        if ($newStatus === 'assigned') {
            if ($role !== 'admin') {
                abort(403, 'ChềEAdmin mới được phân công nhân viên giao hàng!');
            }

            $isDeliveryStaff = User::where('id', $data['delivery_staff_id'])
                ->whereHas('role', fn ($q) => $q->where('name', 'delivery_staff'))
                ->exists();

            if (!$isDeliveryStaff) {
                return back()->with('error', 'Nhân viên được chọn không thuộc vai trò delivery_staff!');
            }
        }

        DB::transaction(function () use ($order, $data, $oldStatus, $newStatus, $role, $user) {
            $updateData = [
                'order_status' => $newStatus,
            ];

            if ($role === 'admin' && !empty($data['payment_status'])) {
                $updateData['payment_status'] = $data['payment_status'];
            }

            if ($newStatus === 'assigned') {
                $updateData['delivery_staff_id'] = $data['delivery_staff_id'];
            }

            $order->update($updateData);

            if ($newStatus !== $oldStatus) {
                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'user_id' => $user->id,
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

    private function getAllowedNextStatusesForRole(Order $order, string $role): array
    {
        $allAllowed = $this->getAllowedNextStatuses($order);

        if ($role === 'admin') {
            return $allAllowed;
        }

        if ($role === 'barista') {
            return array_values(array_intersect($allAllowed, ['preparing', 'ready_for_pickup', 'ready_for_delivery']));
        }

        if ($role === 'delivery_staff') {
            return array_values(array_intersect($allAllowed, ['delivering', 'completed', 'delivery_failed']));
        }

        return [];
    }
}
