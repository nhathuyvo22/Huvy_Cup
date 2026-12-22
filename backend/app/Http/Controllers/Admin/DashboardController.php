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
        $totalRevenue = Order::where('order_status', '!=', 'cancelled')->sum('total_amount');
        $totalOrders = Order::count();
        $averageOrder = $totalOrders > 0 ? round($totalRevenue / $totalOrders) : 0;
        $totalProducts = Product::count();
        $totalCustomers = User::count();

        $paymentStats = Order::select('payment_method', DB::raw('count(*) as total'))
            ->groupBy('payment_method')
            ->pluck('total', 'payment_method')
            ->toArray();

        $popularProducts = OrderItem::select('product_id', 'product_name', DB::raw('SUM(quantity) as sold_qty'), DB::raw('SUM(subtotal) as total_income'))
            ->groupBy('product_id', 'product_name')
            ->orderByDesc('sold_qty')
            ->limit(5)
            ->get();

        $recentOrders = Order::with('user')
            ->latest()
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact(
            'totalRevenue',
            'totalOrders',
            'averageOrder',
            'totalProducts',
            'totalCustomers',
            'paymentStats',
            'popularProducts',
            'recentOrders'
        ));
    }
}
