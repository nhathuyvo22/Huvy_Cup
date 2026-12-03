<?php

use App\Http\Controllers\Cms\AuthController;
use App\Http\Controllers\Cms\CategoryController;
use App\Http\Controllers\Cms\DashboardController;
use App\Http\Controllers\Cms\OrderController;
use App\Http\Controllers\Cms\ProductController;
use App\Http\Controllers\Cms\SizeController;
use App\Http\Controllers\Cms\ToppingController;
use App\Http\Controllers\Cms\UserController;
use App\Http\Middleware\CmsAuthMiddleware;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('cms.dashboard');
});

Route::prefix('cms')->name('cms.')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->name('login.submit');
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

    Route::middleware(CmsAuthMiddleware::class)->group(function () {
        // Nhóm chỉ dành cho Admin
        Route::middleware('role:admin')->group(function () {
            Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

            Route::resource('users', UserController::class)->except(['show']);
            Route::resource('categories', CategoryController::class)->except(['show']);
            Route::resource('products', ProductController::class)->except(['show']);
            Route::resource('sizes', SizeController::class)->except(['show']);
            Route::resource('toppings', ToppingController::class)->except(['show']);
        });

        // Nhóm Đơn hàng: Admin, Barista, Delivery Staff (phân quyền chi tiết trong OrderController)
        Route::middleware('role:admin,barista,delivery_staff')->group(function () {
            Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
            Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
            Route::patch('orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.updateStatus');
        });
    });
});
