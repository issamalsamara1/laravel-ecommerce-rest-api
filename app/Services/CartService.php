<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class CartService
{
    public function getOrCreateCart(User $user): Cart
    {
        return $user->cart()->firstOrCreate([]);
    }

    public function items(Cart $cart): Collection
    {
        return $cart->items()->with('product')->get();
    }

    public function addItem(Cart $cart, Product $product, int $quantity): CartItem
    {
        $quantity = max(1, $quantity);

        $existing = $cart->items()
            ->where('product_id', $product->id)
            ->first();

        $unitPrice = $product->price;

        if ($existing) {
            $existing->quantity += $quantity;
            $existing->unit_price = $unitPrice;
            $existing->total_price = $existing->quantity * $unitPrice;
            $existing->save();

            return $existing;
        }

        return $cart->items()->create([
            'product_id' => $product->id,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'total_price' => $quantity * $unitPrice,
        ]);
    }

    public function updateItemQuantity(CartItem $item, int $quantity): void
    {
        if ($quantity <= 0) {
            $item->delete();

            return;
        }

        $item->quantity = $quantity;
        $item->total_price = $quantity * $item->unit_price;
        $item->save();
    }

    public function removeItem(CartItem $item): void
    {
        $item->delete();
    }

    public function clear(Cart $cart): void
    {
        $cart->items()->delete();
    }
}

