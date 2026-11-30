<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        if ($user->role === 'pembeli') {
            return $order->buyer_id === $user->id;
        }

        if ($user->role === 'penjual') {
            return $order->orderItems()
                ->whereHas('product', fn ($query) => $query->where('seller_id', $user->id))
                ->exists();
        }

        return false;
    }

    public function process(User $user, Order $order): bool
    {
        if ($user->role !== 'penjual') {
            return false;
        }

        return $order->orderItems()
            ->whereHas('product', fn ($query) => $query->where('seller_id', $user->id))
            ->exists();
    }
}
