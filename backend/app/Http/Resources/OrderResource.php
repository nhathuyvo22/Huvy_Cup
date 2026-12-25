<?php

namespace App\Http\Resources;

use App\Services\OrderStatusService;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $statusService = app(OrderStatusService::class);
        $paymentService = app(PaymentService::class);

        return [
            'id' => $this->id,
            'order_code' => $this->order_code,
            'delivery_method' => $this->delivery_method,
            'delivery_address' => $this->delivery_address,
            'receiver_name' => $this->receiver_name,
            'receiver_phone' => $this->receiver_phone,
            'subtotal' => (int) $this->subtotal,
            'delivery_fee' => (int) $this->delivery_fee,
            'total_amount' => (int) $this->total_amount,
            'payment_method' => $this->payment_method,
            'payment_status' => $this->payment_status,
            'order_status' => $this->order_status,
            'note' => $this->note,
            'can_cancel' => $statusService->canCustomerCancel($this->resource),
            'bank_transfer_info' => $paymentService->getBankTransferInfo($this->resource),
            'payment' => $this->whenLoaded('payment', function () {
                return $this->payment ? [
                    'payment_method' => $this->payment->payment_method,
                    'amount' => (int) $this->payment->amount,
                    'payment_status' => $this->payment->payment_status,
                    'transaction_code' => $this->payment->transaction_code,
                    'paid_at' => $this->payment->paid_at?->toIso8601String(),
                ] : null;
            }),
            'items' => $this->whenLoaded('orderItems', function () {
                return $this->orderItems->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'product_id' => $item->product_id,
                        'product_name' => $item->product_name,
                        'size_name' => $item->size_name,
                        'unit_price' => (int) $item->unit_price,
                        'quantity' => (int) $item->quantity,
                        'sugar_level' => (int) $item->sugar_level,
                        'ice_level' => $item->ice_level === 'normal' ? 100 : (int) $item->ice_level,
                        'subtotal' => (int) $item->subtotal,
                        'note' => $item->note,
                        'toppings' => $item->relationLoaded('orderItemToppings')
                            ? $item->orderItemToppings->map(fn ($t) => [
                                'topping_id' => $t->topping_id,
                                'topping_name' => $t->topping_name,
                                'unit_price' => (int) $t->unit_price,
                                'quantity' => (int) $t->quantity,
                            ])->values()
                            : [],
                    ];
                })->values();
            }),
            'status_histories' => $this->whenLoaded('orderStatusHistories', function () {
                return $this->orderStatusHistories->map(fn ($h) => [
                    'old_status' => $h->old_status,
                    'new_status' => $h->new_status,
                    'note' => $h->note,
                    'created_at' => $h->created_at?->toIso8601String(),
                ])->values();
            }),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
