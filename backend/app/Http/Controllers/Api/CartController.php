<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreCartItemRequest;
use App\Http\Requests\Api\UpdateCartItemRequest;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(
        private readonly CartService $cartService
    ) {}

    public function show(Request $request): JsonResponse
    {
        $cart = $this->cartService->getCartPayload($request->user());

        return response()->json([
            'data' => $cart,
        ], 200);
    }

    public function storeItem(StoreCartItemRequest $request): JsonResponse
    {
        $result = $this->cartService->addItem($request->user(), $request->validated());

        return response()->json([
            'message' => 'Đã thêm món vào giỏ hàng.',
            'data' => $result['cart'],
            'warnings' => $result['warnings'],
        ], 201);
    }

    public function updateItem(UpdateCartItemRequest $request, int $id): JsonResponse
    {
        $result = $this->cartService->updateItem($request->user(), $id, $request->validated());

        if ($result === null) {
            return response()->json([
                'message' => 'Không tìm thấy món trong giỏ hàng.',
            ], 404);
        }

        return response()->json([
            'message' => 'Đã cập nhật món trong giỏ hàng.',
            'data' => $result['cart'],
            'warnings' => $result['warnings'],
        ], 200);
    }

    public function destroyItem(Request $request, int $id): JsonResponse
    {
        $deleted = $this->cartService->removeItem($request->user(), $id);

        if (! $deleted) {
            return response()->json([
                'message' => 'Không tìm thấy món trong giỏ hàng.',
            ], 404);
        }

        return response()->json([
            'message' => 'Đã xóa món khỏi giỏ hàng.',
            'data' => $this->cartService->getCartPayload($request->user()),
        ], 200);
    }

    public function clear(Request $request): JsonResponse
    {
        $this->cartService->clearCart($request->user());

        return response()->json([
            'message' => 'Đã làm trống giỏ hàng.',
            'data' => $this->cartService->getCartPayload($request->user()),
        ], 200);
    }
}
