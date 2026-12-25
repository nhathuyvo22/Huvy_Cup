<?php

namespace App\Services;

use App\Models\Order;

class OrderStatusService
{
    public const ALL_STATUSES = [
        'pending',
        'confirmed',
        'preparing',
        'ready_for_pickup',
        'ready_for_delivery',
        'assigned',
        'delivering',
        'completed',
        'delivery_failed',
        'cancelled',
    ];

    public const BARISTA_ALLOWED_STATUSES = [
        'confirmed',
        'preparing',
        'ready_for_pickup',
        'ready_for_delivery',
    ];

    /**
     * @return array<int, string>
     */
    public function getAllowedNextStatuses(Order $order): array
    {
        $isPickup = $order->delivery_method === 'pickup';

        return match ($order->order_status) {
            'pending' => ['confirmed', 'cancelled'],
            'confirmed' => ['preparing', 'cancelled'],
            'preparing' => $isPickup ? ['ready_for_pickup', 'cancelled'] : ['ready_for_delivery', 'cancelled'],
            'ready_for_pickup' => ['completed', 'cancelled'],
            'ready_for_delivery' => ['assigned', 'cancelled'],
            'assigned' => ['delivering', 'cancelled'],
            'delivering' => ['completed', 'delivery_failed'],
            'delivery_failed' => ['assigned', 'cancelled'],
            default => [],
        };
    }

    /**
     * @return array<int, string>
     */
    public function getAllowedNextStatusesForRole(Order $order, string $role): array
    {
        $allAllowed = $this->getAllowedNextStatuses($order);

        if ($role === 'admin') {
            return $allAllowed;
        }

        if ($role === 'barista') {
            return array_values(array_intersect($allAllowed, ['preparing', 'ready_for_pickup', 'ready_for_delivery']));
        }

        if ($role === 'delivery_staff') {
            return array_values(array_intersect($allAllowed, ['delivering', 'completed', 'delivery_failed']));
        }

        if ($role === 'customer') {
            return $this->canCustomerCancel($order) ? ['cancelled'] : [];
        }

        return [];
    }

    public function canCustomerCancel(Order $order): bool
    {
        return $order->order_status === 'pending' && $order->payment_status === 'unpaid';
    }

    public function canTransition(Order $order, string $newStatus, string $role): bool
    {
        return in_array($newStatus, $this->getAllowedNextStatusesForRole($order, $role), true);
    }
}
