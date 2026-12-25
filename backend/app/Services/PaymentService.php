<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use InvalidArgumentException;

class PaymentService
{
    public const ORDER_PAYMENT_STATUSES = ['unpaid', 'paid', 'refunded'];

    public function createInitialPayment(Order $order): Payment
    {
        return Payment::create([
            'order_id' => $order->id,
            'payment_method' => $order->payment_method,
            'amount' => (int) $order->total_amount,
            'transaction_code' => null,
            'payment_status' => 'pending',
            'paid_at' => null,
        ]);
    }

    /**
     * Đồng bộ trạng thái thanh toán giữa orders và payments.
     */
    public function syncPaymentStatus(Order $order, string $newOrderPaymentStatus, ?string $transactionCode = null): void
    {
        if (! in_array($newOrderPaymentStatus, self::ORDER_PAYMENT_STATUSES, true)) {
            throw new InvalidArgumentException('Trạng thái thanh toán không hợp lệ.');
        }

        $current = $order->payment_status;

        // Validate transitions: unpaid -> paid; paid -> refunded
        if ($newOrderPaymentStatus !== $current) {
            $allowed = match ($current) {
                'unpaid' => ['paid'],
                'paid' => ['refunded'],
                default => [],
            };

            if (! in_array($newOrderPaymentStatus, $allowed, true)) {
                throw new InvalidArgumentException("Không thể chuyển trạng thái thanh toán từ '{$current}' sang '{$newOrderPaymentStatus}'.");
            }
        }

        $order->payment_status = $newOrderPaymentStatus;
        $order->save();

        $payment = Payment::query()->where('order_id', $order->id)->first();
        if (! $payment) {
            $payment = $this->createInitialPayment($order);
        }

        $mappedPaymentStatus = match ($newOrderPaymentStatus) {
            'paid' => 'paid',
            'refunded' => 'refunded',
            default => 'pending',
        };

        $payment->payment_status = $mappedPaymentStatus;
        if ($newOrderPaymentStatus === 'paid' && $payment->paid_at === null) {
            $payment->paid_at = now();
        }
        if ($transactionCode !== null && trim($transactionCode) !== '') {
            $payment->transaction_code = trim($transactionCode);
        }

        $payment->save();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getBankTransferInfo(Order $order): ?array
    {
        if (
            $order->payment_method !== 'banking'
            || $order->payment_status !== 'unpaid'
            || $order->order_status === 'cancelled'
        ) {
            return null;
        }

        $bankInfo = config('huvy_cup.bank_info', []);

        return [
            'bank_name' => $bankInfo['bank_name'] ?? '',
            'account_number' => $bankInfo['account_number'] ?? '',
            'account_name' => $bankInfo['account_name'] ?? '',
            'amount' => (int) $order->total_amount,
            'transfer_content' => $order->order_code,
        ];
    }
}
