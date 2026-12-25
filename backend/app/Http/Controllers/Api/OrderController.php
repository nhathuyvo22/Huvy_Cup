<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService
    ) {}

    public function index(Request $request)
    {
        $perPage = max(1, min((int) $request->integer('per_page', 10), 50));

        $query = Order::query()
            ->where('user_id', $request->user()->id)
            ->with(['orderItems.orderItemToppings', 'payment'])
            ->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('order_status', (string) $request->query('status'));
        }

        return OrderResource::collection($query->paginate($perPage));
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $order = Order::query()
            ->where('user_id', $request->user()->id)
            ->with([
                'orderItems.orderItemToppings',
                'payment',
                'orderStatusHistories' => fn ($q) => $q->orderByDesc('created_at'),
            ])
            ->find($id);

        if (! $order) {
            return response()->json([
                'message' => 'Không tìm thấy đơn hàng.',
            ], 404);
        }

        return response()->json([
            'data' => new OrderResource($order),
        ], 200);
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $idempotencyKey = trim((string) $request->header('Idempotency-Key', ''));
        if ($idempotencyKey === '' || strlen($idempotencyKey) > 128) {
            return response()->json([
                'message' => 'Vui lòng cung cấp header Idempotency-Key hợp lệ (tối đa 128 ký tự).',
            ], 422);
        }

        $result = $this->orderService->placeOrder(
            $request->user(),
            $request->validated(),
            $idempotencyKey
        );

        return response()->json($result['body'], $result['status']);
    }

    public function cancel(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $result = $this->orderService->cancelByCustomer(
            $request->user(),
            $id,
            $data['reason'] ?? null
        );

        return response()->json($result['body'], $result['status']);
    }
}
