<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    public function update(User $user, Product $product): bool
    {
        return $user->role === 'penjual' && $user->id === $product->seller_id;
    }

    public function delete(User $user, Product $product): bool
    {
        return $user->role === 'penjual' && $user->id === $product->seller_id;
    }
}
