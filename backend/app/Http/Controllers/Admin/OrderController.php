<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\User;
use App\Services\OrderStatusService;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderStatusService $orderStatusService,
        private readonly PaymentService $paymentService
    ) {}

    public function index(Request $request)
    {
        $user = User::with('role')->findOrFail(Auth::id());
        $role = $user->role?->name ?? '';

        $query = Order::with('user')->latest();

        if ($role === 'delivery_staff') {
            $query->where('delivery_staff_id', $user->id);
        } elseif ($role === 'barista') {
            $query->whereIn('order_status', OrderStatusService::BARISTA_ALLOWED_STATUSES);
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
        $role = $user->role?->name ?? '';

        if ($role === 'delivery_staff' && $order->delivery_staff_id !== $user->id) {
            abort(403, 'Bạn không có quyền xem đơn hàng này!');
        }
        if ($role === 'barista' && ! in_array($order->order_status, OrderStatusService::BARISTA_ALLOWED_STATUSES, true)) {
            abort(403, 'Bạn không có quyền xem đơn hàng này!');
        }

        $order->load([
            'user',
            'deliveryStaff',
            'orderItems.orderItemToppings',
            'payment',
            'orderStatusHistories' => fn ($q) => $q->with('user')->orderByDesc('created_at'),
        ]);

        $allowedNextStatuses = $this->orderStatusService->getAllowedNextStatusesForRole($order, $role);
        $deliveryStaffs = $role === 'admin'
            ? User::query()
                ->where('status', 'active')
                ->whereHas('role', fn ($q) => $q->where('name', 'delivery_staff'))
                ->get()
            : collect();

        return view('admin.orders.show', compact('order', 'allowedNextStatuses', 'deliveryStaffs'));
    }

    public function updateStatus(Request $request, Order $order)
    {
        $user = User::with('role')->findOrFail(Auth::id());
        $role = $user->role?->name ?? '';

        if ($role === 'delivery_staff' && $order->delivery_staff_id !== $user->id) {
            abort(403, 'Bạn không có quyền cập nhật đơn hàng này!');
        }
        if ($role === 'barista' && ! in_array($order->order_status, OrderStatusService::BARISTA_ALLOWED_STATUSES, true)) {
            abort(403, 'Bạn không có quyền cập nhật đơn hàng này!');
        }

        $data = $request->validate([
            'order_status' => 'required|in:' . implode(',', OrderStatusService::ALL_STATUSES),
            'payment_status' => 'nullable|in:unpaid,paid,refunded',
            'transaction_code' => 'nullable|string|max:100',
            'delivery_staff_id' => 'required_if:order_status,assigned|nullable|exists:users,id',
            'note' => 'nullable|string|max:255',
        ]);

        $result = DB::transaction(function () use ($order, $data, $role, $user): array {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($role === 'delivery_staff' && $lockedOrder->delivery_staff_id !== $user->id) {
                return ['abort' => 403, 'message' => 'Bạn không có quyền cập nhật đơn hàng này!'];
            }

            $oldStatus = $lockedOrder->order_status;
            $newStatus = $data['order_status'];

            if ($newStatus !== $oldStatus && ! $this->orderStatusService->canTransition($lockedOrder, $newStatus, $role)) {
                return ['error' => "Bạn không có quyền hoặc không thể chuyển trạng thái từ '{$oldStatus}' sang '{$newStatus}'!"];
            }

            // Payment status changes (only admin may change banking/refunded; delivery_staff may mark cash paid on their assigned order)
            $effectivePaymentStatus = $lockedOrder->payment_status;
            if (! empty($data['payment_status']) && $data['payment_status'] !== $lockedOrder->payment_status) {
                if ($role === 'barista') {
                    return ['abort' => 403, 'message' => 'Barista không có quyền xác nhận thanh toán!'];
                }

                if ($role === 'delivery_staff') {
                    if ($lockedOrder->payment_method !== 'cash' || $data['payment_status'] !== 'paid') {
                        return ['abort' => 403, 'message' => 'Nhân viên giao hàng chỉ được xác nhận đã thu tiền mặt!'];
                    }

                    if ($oldStatus !== 'delivering' || ! in_array($newStatus, ['delivering', 'completed'], true)) {
                        return ['error' => 'Chỉ được xác nhận đã thu tiền mặt khi đơn hàng đang giao (delivering) hoặc khi hoàn tất giao hàng!'];
                    }
                }

                $effectivePaymentStatus = $data['payment_status'];
            }

            // Banking orders cannot be confirmed before payment is paid
            if ($newStatus === 'confirmed' && $lockedOrder->payment_method === 'banking' && $effectivePaymentStatus !== 'paid') {
                return ['error' => 'Đơn hàng chuyển khoản phải được xác nhận thanh toán trước khi xác nhận đơn!'];
            }

            // Assign only active delivery_staff by admin
            if ($newStatus === 'assigned') {
                if ($role !== 'admin') {
                    return ['abort' => 403, 'message' => 'Chỉ Admin mới được phân công nhân viên giao hàng!'];
                }

                $isActiveDeliveryStaff = User::query()
                    ->whereKey($data['delivery_staff_id'])
                    ->where('status', 'active')
                    ->whereHas('role', fn ($q) => $q->where('name', 'delivery_staff'))
                    ->exists();

                if (! $isActiveDeliveryStaff) {
                    return ['error' => 'Nhân viên được chọn phải có vai trò delivery_staff và đang hoạt động!'];
                }

                $lockedOrder->delivery_staff_id = $data['delivery_staff_id'];
            }

            // Cash orders must be paid before marking completed
            if ($newStatus === 'completed' && $lockedOrder->payment_method === 'cash' && $effectivePaymentStatus !== 'paid') {
                return ['error' => 'Vui lòng xác nhận đã thu tiền mặt trước khi hoàn tất đơn hàng!'];
            }

            // Refunded banking orders cannot be completed as valid paid orders
            if ($newStatus === 'completed' && $lockedOrder->payment_method === 'banking' && $effectivePaymentStatus !== 'paid') {
                return ['error' => 'Đơn hàng chuyển khoản phải ở trạng thái đã thanh toán mới được hoàn tất!'];
            }

            if ($effectivePaymentStatus !== $lockedOrder->payment_status) {
                try {
                    $this->paymentService->syncPaymentStatus(
                        $lockedOrder,
                        $effectivePaymentStatus,
                        $data['transaction_code'] ?? null
                    );
                } catch (InvalidArgumentException $e) {
                    return ['error' => $e->getMessage()];
                }
            }

            $lockedOrder->order_status = $newStatus;
            $lockedOrder->save();

            if ($newStatus !== $oldStatus) {
                OrderStatusHistory::create([
                    'order_id' => $lockedOrder->id,
                    'user_id' => $user->id,
                    'old_status' => $oldStatus,
                    'new_status' => $newStatus,
                    'note' => $data['note'] ?? null,
                ]);
            }

            return ['success' => 'Cập nhật trạng thái đơn hàng thành công!'];
        });

        if (isset($result['abort'])) {
            abort($result['abort'], $result['message']);
        }

        if (isset($result['error'])) {
            return back()->with('error', $result['error']);
        }

        return back()->with('success', $result['success']);
    }
}
