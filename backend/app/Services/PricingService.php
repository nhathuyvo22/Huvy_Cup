<?php

namespace App\Services;

use App\Models\ProductSize;
use InvalidArgumentException;

class PricingService
{
    public function getActiveSizePrice(int $productId, int $sizeId): ?int
    {
        $productSize = ProductSize::query()
            ->where('product_id', $productId)
            ->where('size_id', $sizeId)
            ->where('status', 'active')
            ->first();

        return $productSize ? (int) $productSize->price : null;
    }

    /**
     * @param  array<int, array{price: int, quantity: int}>  $toppings
     */
    public function calculateToppingTotalPerCup(array $toppings): int
    {
        $total = 0;

        foreach ($toppings as $topping) {
            $price = (int) $topping['price'];
            $quantity = (int) $topping['quantity'];

            if ($price < 0 || $quantity < 1) {
                throw new InvalidArgumentException('Giá hoặc số lượng topping không hợp lệ.');
            }

            $total += $price * $quantity;
        }

        return $total;
    }

    /**
     * Tính giá một dòng đồ uống hoàn toàn bằng số nguyên VNĐ.
     *
     * @param  array<int, array{price: int, quantity: int}>  $toppings
     * @return array{
     *   base_price: int,
     *   topping_total_per_cup: int,
     *   cup_price: int,
     *   quantity: int,
     *   item_subtotal: int
     * }
     */
    public function calculateItemPrices(int $basePrice, array $toppings, int $quantity): array
    {
        if ($basePrice < 0 || $quantity < 1) {
            throw new InvalidArgumentException('Giá cơ bản hoặc số lượng ly không hợp lệ.');
        }

        $toppingTotalPerCup = $this->calculateToppingTotalPerCup($toppings);
        $cupPrice = $basePrice + $toppingTotalPerCup;
        $itemSubtotal = $cupPrice * $quantity;

        return [
            'base_price' => $basePrice,
            'topping_total_per_cup' => $toppingTotalPerCup,
            'cup_price' => $cupPrice,
            'quantity' => $quantity,
            'item_subtotal' => $itemSubtotal,
        ];
    }

    public function calculateDeliveryFee(string $deliveryMethod, int $subtotal): int
    {
        if ($subtotal < 0) {
            throw new InvalidArgumentException('Tạm tính không hợp lệ.');
        }

        if ($deliveryMethod === 'pickup') {
            return 0;
        }

        if ($deliveryMethod !== 'delivery') {
            throw new InvalidArgumentException('Phương thức nhận hàng không hợp lệ.');
        }

        $threshold = (int) config('huvy_cup.free_shipping_threshold', 150000);
        if ($subtotal >= $threshold) {
            return 0;
        }

        return (int) config('huvy_cup.delivery_fee', 15000);
    }

    /**
     * @return array{
     *   subtotal: int,
     *   delivery_fee: int,
     *   total_amount: int
     * }
     */
    public function calculateOrderTotals(int $subtotal, string $deliveryMethod): array
    {
        $deliveryFee = $this->calculateDeliveryFee($deliveryMethod, $subtotal);

        return [
            'subtotal' => $subtotal,
            'delivery_fee' => $deliveryFee,
            'total_amount' => $subtotal + $deliveryFee,
        ];
    }
}
