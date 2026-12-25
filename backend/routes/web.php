<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\SizeController;
use App\Http\Controllers\Admin\ToppingController;
use App\Http\Controllers\Admin\ToppingConflictController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Middleware\AuthMiddleware;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('admin.dashboard');
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->name('login.submit');
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

    Route::middleware(AuthMiddleware::class)->group(function () {
        // Nhóm chỉ dành cho Admin
        Route::middleware('role:admin')->group(function () {
            Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

            Route::resource('users', UserController::class)->except(['show', 'destroy']);
            Route::resource('categories', CategoryController::class)->except(['show']);
            Route::resource('products', ProductController::class)->except(['show']);
            Route::resource('sizes', SizeController::class)->except(['show']);
            Route::resource('toppings', ToppingController::class)->except(['show']);
            Route::resource('topping-conflicts', ToppingConflictController::class)->except(['show', 'destroy']);
            Route::patch('topping-conflicts/{toppingConflict}/toggle', [ToppingConflictController::class, 'toggle'])->name('topping-conflicts.toggle');
        });

        // Nhóm Đơn hàng: Admin, Barista, Delivery Staff (phân quyền chi tiết trong OrderController)
        Route::middleware('role:admin,barista,delivery_staff')->group(function () {
            Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
            Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
            Route::patch('orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.updateStatus');
        });
    });
});
