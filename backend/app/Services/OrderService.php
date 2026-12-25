<?php

namespace App\Services;

use App\Http\Resources\OrderResource;
use App\Models\Cart;
use App\Models\IdempotencyKey;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderService
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly CheckoutService $checkoutService,
        private readonly PaymentService $paymentService,
        private readonly OrderStatusService $orderStatusService
    ) {}

    /**
     * Tạo đơn hàng từ giỏ hàng trong DB transaction kèm Idempotency-Key & checkout_token.
     *
     * @param  array<string, mixed>  $data
     * @return array{status: int, body: array<string, mixed>}
     */
    public function placeOrder(User $user, array $data, string $idempotencyKey): array
    {
        $requestHash = hash('sha256', (string) json_encode([
            'delivery_method' => $data['delivery_method'],
            'address_id' => isset($data['address_id']) ? (int) $data['address_id'] : null,
            'receiver_name' => $data['receiver_name'] ?? null,
            'receiver_phone' => $data['receiver_phone'] ?? null,
            'payment_method' => $data['payment_method'],
            'note' => $data['note'] ?? null,
            'expected_total_amount' => (int) $data['expected_total_amount'],
            'checkout_token' => $data['checkout_token'],
        ], JSON_UNESCAPED_UNICODE));

        // Fast idempotency check before entering heavy work
        $existingKey = IdempotencyKey::query()
            ->where('user_id', $user->id)
            ->where('key', $idempotencyKey)
            ->first();

        if ($existingKey) {
            return $this->handleExistingIdempotencyKey($existingKey, $requestHash);
        }

        try {
            return DB::transaction(function () use ($user, $data, $idempotencyKey, $requestHash): array {
                // Re-check inside transaction
                $existingInside = IdempotencyKey::query()
                    ->where('user_id', $user->id)
                    ->where('key', $idempotencyKey)
                    ->lockForUpdate()
                    ->first();

                if ($existingInside) {
                    return $this->handleExistingIdempotencyKey($existingInside, $requestHash);
                }

                // Lock cart row and its items for this customer
                $cart = Cart::query()
                    ->where('user_id', $user->id)
                    ->lockForUpdate()
                    ->first();

                if (! $cart) {
                    return [
                        'status' => 422,
                        'body' => ['message' => 'Giỏ hàng đang trống.'],
                    ];
                }

                $cart->cartItems()->lockForUpdate()->get();

                // Recompute full preview against live DB
                $preview = $this->checkoutService->preview($user, $data);

                if (! $preview['can_place_order']) {
                    return [
                        'status' => 422,
                        'body' => [
                            'message' => 'Giỏ hàng có món không còn khả dụng hoặc vi phạm quy tắc topping. Vui lòng cập nhật lại.',
                            'data' => $preview,
                        ],
                    ];
                }

                // Verify checkout token & fingerprint
                $tokenCheck = $this->checkoutService->verifyToken(
                    (string) $data['checkout_token'],
                    $user->id,
                    (string) $preview['fingerprint']
                );

                if (! $tokenCheck['valid']) {
                    return [
                        'status' => 409,
                        'body' => [
                            'message' => $tokenCheck['reason'],
                            'data' => $preview,
                        ],
                    ];
                }

                if ((int) $data['expected_total_amount'] !== (int) $preview['total_amount']) {
                    return [
                        'status' => 409,
                        'body' => [
                            'message' => 'Tổng tiền đơn hàng đã thay đổi. Vui lòng xác nhận lại.',
                            'data' => $preview,
                        ],
                    ];
                }

                $order = Order::create([
                    'user_id' => $user->id,
                    'delivery_staff_id' => null,
                    'order_code' => $this->generateOrderCode(),
                    'delivery_method' => $preview['delivery_method'],
                    'delivery_address' => $preview['receiver']['delivery_address'],
                    'receiver_name' => $preview['receiver']['receiver_name'],
                    'receiver_phone' => $preview['receiver']['receiver_phone'],
                    'subtotal' => $preview['subtotal'],
                    'delivery_fee' => $preview['delivery_fee'],
                    'total_amount' => $preview['total_amount'],
                    'payment_method' => $preview['payment_method'],
                    'payment_status' => 'unpaid',
                    'order_status' => 'pending',
                    'note' => $preview['note'],
                ]);

                foreach ($preview['items'] as $item) {
                    $orderItem = OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $item['product_id'],
                        'product_name' => $item['product_name'],
                        'size_name' => $item['size_name'],
                        'unit_price' => $item['base_price'], // Giá đồ uống theo size, chưa gồm topping
                        'quantity' => $item['quantity'],
                        'sugar_level' => $item['sugar_level'],
                        'ice_level' => (string) $item['ice_level'],
                        'subtotal' => $item['item_subtotal'], // Đã gồm topping × số ly
                        'note' => $item['note'],
                    ]);

                    foreach ($item['toppings'] as $topping) {
                        $orderItem->orderItemToppings()->create([
                            'topping_id' => $topping['topping_id'],
                            'topping_name' => $topping['name'],
                            'unit_price' => $topping['price'],
                            'quantity' => $topping['quantity'],
                        ]);
                    }
                }

                $this->paymentService->createInitialPayment($order);

                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'user_id' => $user->id,
                    'old_status' => null,
                    'new_status' => 'pending',
                    'note' => 'Khách hàng tạo đơn hàng.',
                ]);

                // Clear cart items after successful order creation
                $cart->cartItems()->delete();

                $order->load([
                    'orderItems.orderItemToppings',
                    'payment',
                    'orderStatusHistories' => fn ($q) => $q->orderByDesc('created_at'),
                ]);

                $body = [
                    'message' => 'Đặt hàng thành công.',
                    'data' => (new OrderResource($order))->resolve(),
                    'warnings' => $preview['warnings'],
                ];

                IdempotencyKey::create([
                    'user_id' => $user->id,
                    'key' => $idempotencyKey,
                    'request_hash' => $requestHash,
                    'order_id' => $order->id,
                    'response_status' => 201,
                    'response_body' => (string) json_encode($body, JSON_UNESCAPED_UNICODE),
                ]);

                return [
                    'status' => 201,
                    'body' => $body,
                ];
            });
        } catch (UniqueConstraintViolationException) {
            $existing = IdempotencyKey::query()
                ->where('user_id', $user->id)
                ->where('key', $idempotencyKey)
                ->first();

            if ($existing) {
                return $this->handleExistingIdempotencyKey($existing, $requestHash);
            }

            return [
                'status' => 409,
                'body' => ['message' => 'Yêu cầu đặt hàng bị trùng lặp. Vui lòng thử lại.'],
            ];
        }
    }

    /**
     * Hủy đơn hàng bởi khách hàng (chỉ pending && unpaid, lockForUpdate).
     *
     * @return array{status: int, body: array<string, mixed>}
     */
    public function cancelByCustomer(User $user, int $orderId, ?string $reason = null): array
    {
        return DB::transaction(function () use ($user, $orderId, $reason): array {
            $order = Order::query()
                ->where('user_id', $user->id)
                ->whereKey($orderId)
                ->lockForUpdate()
                ->first();

            if (! $order) {
                return [
                    'status' => 404,
                    'body' => ['message' => 'Không tìm thấy đơn hàng.'],
                ];
            }

            if (! $this->orderStatusService->canCustomerCancel($order)) {
                return [
                    'status' => 409,
                    'body' => ['message' => 'Chỉ có thể hủy đơn hàng đang chờ xác nhận và chưa thanh toán. Với đơn đã thanh toán, vui lòng liên hệ cửa hàng.'],
                ];
            }

            $oldStatus = $order->order_status;
            $order->order_status = 'cancelled';
            $order->save();

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'user_id' => $user->id,
                'old_status' => $oldStatus,
                'new_status' => 'cancelled',
                'note' => $reason !== null && trim($reason) !== '' ? trim($reason) : 'Khách hàng hủy đơn hàng.',
            ]);

            $order->load([
                'orderItems.orderItemToppings',
                'payment',
                'orderStatusHistories' => fn ($q) => $q->orderByDesc('created_at'),
            ]);

            return [
                'status' => 200,
                'body' => [
                    'message' => 'Đã hủy đơn hàng.',
                    'data' => (new OrderResource($order))->resolve(),
                ],
            ];
        });
    }

    /**
     * @return array{status: int, body: array<string, mixed>}
     */
    private function handleExistingIdempotencyKey(IdempotencyKey $record, string $requestHash): array
    {
        if (! hash_equals($record->request_hash, $requestHash)) {
            return [
                'status' => 409,
                'body' => ['message' => 'Idempotency-Key đã được sử dụng với dữ liệu đơn hàng khác.'],
            ];
        }

        $decoded = json_decode($record->response_body, true);

        return [
            'status' => $record->response_status,
            'body' => is_array($decoded) ? $decoded : ['message' => 'Đơn hàng đã được xử lý trước đó.'],
        ];
    }

    private function generateOrderCode(): string
    {
        do {
            $code = 'HC-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));
        } while (Order::query()->where('order_code', $code)->exists());

        return $code;
    }
}
