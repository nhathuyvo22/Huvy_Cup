<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\CheckoutPreviewRequest;
use App\Services\CheckoutService;
use Illuminate\Http\JsonResponse;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CheckoutService $checkoutService
    ) {}

    public function preview(CheckoutPreviewRequest $request): JsonResponse
    {
        $preview = $this->checkoutService->preview($request->user(), $request->validated());

        return response()->json([
            'data' => $preview,
            'warnings' => $preview['warnings'],
        ], 200);
    }
}
