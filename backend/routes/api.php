<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProductController;

// API lấy danh sách danh mục
Route::get('/categories', [CategoryController::class, 'index']);

// API lấy chi tiết danh mục
Route::get('/categories/{id}', [CategoryController::class, 'show']);

// API lấy thông tin người dùng đăng nhập
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
Route::get('/products/{id}', [ProductController::class, 'show']);
