<?php

namespace App\Services;

use App\Models\Address;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly PricingService $pricingService
    ) {}

    /**
     * Xây dựng Checkout Preview kèm checkout_token có chữ ký HMAC và thời hạn.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function preview(User $user, array $data): array
    {
        $cart = $this->cartService->getCartPayload($user);

        if (empty($cart['items'])) {
            throw ValidationException::withMessages([
                'cart' => ['Giỏ hàng đang trống. Vui lòng thêm món trước khi thanh toán.'],
            ]);
        }

        $deliveryMethod = (string) $data['delivery_method'];
        $paymentMethod = (string) $data['payment_method'];

        if ($paymentMethod === 'banking') {
            $bankInfo = config('huvy_cup.bank_info', []);
            if (
                empty(trim((string) ($bankInfo['bank_name'] ?? '')))
                || empty(trim((string) ($bankInfo['account_number'] ?? '')))
                || empty(trim((string) ($bankInfo['account_name'] ?? '')))
            ) {
                throw ValidationException::withMessages([
                    'payment_method' => ['Phương thức chuyển khoản ngân hàng hiện chưa được cấu hình. Vui lòng chọn thanh toán tiền mặt.'],
                ]);
            }
        }
        $note = isset($data['note']) && is_string($data['note']) && trim($data['note']) !== ''
            ? trim($data['note'])
            : null;

        $receiver = $this->resolveReceiver($user, $deliveryMethod, $data);
        $totals = $this->pricingService->calculateOrderTotals((int) $cart['subtotal'], $deliveryMethod);

        $canPlaceOrder = ! $cart['has_unavailable_items'];
        $fingerprint = $this->computeFingerprint(
            $user->id,
            $cart['items'],
            $totals['subtotal'],
            $totals['delivery_fee'],
            $totals['total_amount'],
            $deliveryMethod,
            $paymentMethod,
            $receiver,
            $note
        );

        $ttlMinutes = (int) config('huvy_cup.checkout_token_ttl_minutes', 15);
        $expiresAt = now()->addMinutes($ttlMinutes)->timestamp;
        $checkoutToken = $this->issueToken($user->id, $fingerprint, $expiresAt);

        return [
            'items' => $cart['items'],
            'subtotal' => $totals['subtotal'],
            'delivery_fee' => $totals['delivery_fee'],
            'total_amount' => $totals['total_amount'],
            'delivery_method' => $deliveryMethod,
            'payment_method' => $paymentMethod,
            'receiver' => $receiver,
            'note' => $note,
            'warnings' => $cart['warnings'],
            'can_place_order' => $canPlaceOrder,
            'checkout_token' => $canPlaceOrder ? $checkoutToken : null,
            'checkout_token_expires_at' => $canPlaceOrder ? $expiresAt : null,
            'fingerprint' => $fingerprint,
        ];
    }

    /**
     * Xác minh checkout_token (chữ ký, user, thời hạn, fingerprint).
     */
    public function verifyToken(string $token, int $userId, string $currentFingerprint): array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 2) {
            return ['valid' => false, 'reason' => 'Checkout token không hợp lệ.'];
        }

        [$encodedPayload, $signature] = $parts;
        $expectedSig = $this->sign($encodedPayload);

        if (! hash_equals($expectedSig, $signature)) {
            return ['valid' => false, 'reason' => 'Checkout token không hợp lệ hoặc đã bị chỉnh sửa.'];
        }

        $decoded = json_decode(base64_decode($encodedPayload, true) ?: '', true);
        if (! is_array($decoded)) {
            return ['valid' => false, 'reason' => 'Checkout token không hợp lệ.'];
        }

        if ((int) ($decoded['uid'] ?? 0) !== $userId) {
            return ['valid' => false, 'reason' => 'Checkout token không thuộc về tài khoản này.'];
        }

        if ((int) ($decoded['exp'] ?? 0) < now()->timestamp) {
            return ['valid' => false, 'reason' => 'Checkout token đã hết hạn. Vui lòng xem lại đơn hàng.'];
        }

        if (! hash_equals((string) ($decoded['fp'] ?? ''), $currentFingerprint)) {
            return ['valid' => false, 'reason' => 'Thông tin giỏ hàng, giá hoặc nhận hàng đã thay đổi. Vui lòng xác nhận lại.'];
        }

        return ['valid' => true, 'reason' => null];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{address_id: int|null, delivery_address: string|null, receiver_name: string, receiver_phone: string|null}
     */
    private function resolveReceiver(User $user, string $deliveryMethod, array $data): array
    {
        if ($deliveryMethod === 'pickup') {
            $name = isset($data['receiver_name']) && is_string($data['receiver_name']) && trim($data['receiver_name']) !== ''
                ? trim($data['receiver_name'])
                : trim((string) $user->name);
            $rawPhone = isset($data['receiver_phone']) && is_string($data['receiver_phone']) && trim($data['receiver_phone']) !== ''
                ? $data['receiver_phone']
                : $user->phone;
            $phone = $this->normalizePhone($rawPhone);

            if ($name === '') {
                throw ValidationException::withMessages([
                    'receiver_name' => ['Vui lòng nhập tên người nhận khi nhận tại cửa hàng.'],
                ]);
            }

            if ($phone === null || ! preg_match('/^0[0-9]{9}$/', $phone)) {
                throw ValidationException::withMessages([
                    'receiver_phone' => ['Vui lòng cung cấp số điện thoại người nhận hợp lệ (0xxxxxxxxx hoặc +84xxxxxxxxx).'],
                ]);
            }

            return [
                'address_id' => null,
                'delivery_address' => 'Tại quầy Huvy Cup',
                'receiver_name' => $name,
                'receiver_phone' => $phone,
            ];
        }

        $addressId = isset($data['address_id']) ? (int) $data['address_id'] : 0;
        if ($addressId <= 0) {
            throw ValidationException::withMessages([
                'address_id' => ['Vui lòng chọn địa chỉ giao hàng.'],
            ]);
        }

        $address = Address::query()
            ->where('user_id', $user->id)
            ->whereKey($addressId)
            ->first();

        if (! $address) {
            throw ValidationException::withMessages([
                'address_id' => ['Địa chỉ giao hàng không tồn tại hoặc không thuộc sở hữu của bạn.'],
            ]);
        }

        return [
            'address_id' => $address->id,
            'delivery_address' => $address->address,
            'receiver_name' => $address->recipient_name,
            'receiver_phone' => $address->phone,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<string, mixed>  $receiver
     */
    public function computeFingerprint(
        int $userId,
        array $items,
        int $subtotal,
        int $deliveryFee,
        int $totalAmount,
        string $deliveryMethod,
        string $paymentMethod,
        array $receiver,
        ?string $note = null
    ): string {
        $normalizedItems = array_map(function (array $item) {
            $toppings = array_map(fn (array $t) => [
                'id' => (int) $t['topping_id'],
                'p' => (int) $t['price'],
                'q' => (int) $t['quantity'],
            ], $item['toppings']);
            usort($toppings, fn (array $a, array $b) => $a['id'] <=> $b['id']);

            return [
                'id' => (int) $item['id'],
                'pid' => (int) $item['product_id'],
                'sid' => (int) $item['size_id'],
                'q' => (int) $item['quantity'],
                'sg' => (int) $item['sugar_level'],
                'ic' => (int) $item['ice_level'],
                'n' => $item['note'] ?? '',
                'bp' => (int) $item['base_price'],
                'sub' => (int) $item['item_subtotal'],
                't' => $toppings,
            ];
        }, $items);

        $payload = json_encode([
            'uid' => $userId,
            'items' => $normalizedItems,
            'sub' => $subtotal,
            'fee' => $deliveryFee,
            'tot' => $totalAmount,
            'dm' => $deliveryMethod,
            'pm' => $paymentMethod,
            'note' => $note ?? '',
            'rec' => [
                'aid' => $receiver['address_id'],
                'addr' => $receiver['delivery_address'],
                'name' => $receiver['receiver_name'],
                'phone' => $receiver['receiver_phone'],
            ],
        ], JSON_UNESCAPED_UNICODE);

        return hash('sha256', (string) $payload);
    }

    private function normalizePhone(mixed $phone): ?string
    {
        if (! is_string($phone)) {
            return null;
        }

        $cleaned = preg_replace('/[\s\-\.]+/', '', trim($phone));
        if ($cleaned === null || $cleaned === '') {
            return null;
        }

        if (str_starts_with($cleaned, '+84')) {
            $cleaned = '0' . substr($cleaned, 3);
        }

        return $cleaned;
    }

    private function issueToken(int $userId, string $fingerprint, int $expiresAt): string
    {
        $encoded = base64_encode((string) json_encode([
            'uid' => $userId,
            'fp' => $fingerprint,
            'exp' => $expiresAt,
        ]));

        return $encoded . '.' . $this->sign($encoded);
    }

    private function sign(string $encodedPayload): string
    {
        $key = (string) config('app.key');

        return hash_hmac('sha256', $encodedPayload, $key);
    }
}
