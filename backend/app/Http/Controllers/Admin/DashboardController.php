<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        // Doanh thu thực nhận: chỉ đơn đã thanh toán (paid) và chưa bị hủy
        $paidOrdersQuery = Order::query()
            ->where('payment_status', 'paid')
            ->where('order_status', '!=', 'cancelled');

        $totalRevenue = (int) (clone $paidOrdersQuery)->sum('total_amount');
        $paidOrdersCount = (clone $paidOrdersQuery)->count();

        // Giá trị đơn hàng chưa hủy (gồm cả unpaid để theo dõi quy mô)
        $activeOrdersValue = (int) Order::query()
            ->where('order_status', '!=', 'cancelled')
            ->sum('total_amount');

        $totalOrders = Order::count();
        $completedOrders = Order::where('order_status', 'completed')->count();

        // Tử số & mẫu số cùng tập đơn đã thanh toán chưa hủy
        $averageOrder = $paidOrdersCount > 0 ? (int) round($totalRevenue / $paidOrdersCount) : 0;

        $totalProducts = Product::count();
        $totalCustomers = User::whereHas('role', fn ($q) => $q->where('name', 'customer'))->count();

        $paymentStats = Order::select('payment_method', DB::raw('count(*) as total'))
            ->groupBy('payment_method')
            ->pluck('total', 'payment_method')
            ->toArray();

        // Chỉ tính sản phẩm bán chạy từ đơn đã hoàn tất (completed)
        $popularProducts = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.order_status', 'completed')
            ->select(
                'order_items.product_id',
                'order_items.product_name',
                DB::raw('SUM(order_items.quantity) as sold_qty'),
                DB::raw('SUM(order_items.subtotal) as total_income')
            )
            ->groupBy('order_items.product_id', 'order_items.product_name')
            ->orderByDesc('sold_qty')
            ->limit(5)
            ->get();

        $recentOrders = Order::with('user')
            ->latest()
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact(
            'totalRevenue',
            'activeOrdersValue',
            'paidOrdersCount',
            'totalOrders',
            'completedOrders',
            'averageOrder',
            'totalProducts',
            'totalCustomers',
            'paymentStats',
            'popularProducts',
            'recentOrders'
        ));
    }
}
