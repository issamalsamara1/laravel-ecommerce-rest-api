<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Discount;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Listeners\SendOrderPlacedEmail;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(
        private readonly CartService $cartService,
    ) {
    }

    public function listForUser(User $user): Collection
    {
        if ($user->isAdmin()) {
            return Order::with(['items.product', 'payment'])->get();
        }

        return $user->orders()->with(['items.product', 'payment'])->get();
    }

    public function createFromCart(User $user, ?string $discountCode = null, array $addresses = []): Order
    {
        $cart = $this->cartService->getOrCreateCart($user);
        $items = $this->cartService->items($cart);

        if ($items->isEmpty()) {
            throw new \RuntimeException('Cart is empty.');
        }

        return DB::transaction(function () use ($user, $cart, $items, $discountCode, $addresses): Order {
            $subtotal = $items->sum('total_price');
            $discountTotal = 0;

            if ($discountCode !== null) {
                $discount = Discount::query()
                    ->where('code', $discountCode)
                    ->where('is_active', true)
                    ->first();

                if ($discount) {
                    $discountTotal = $discount->type === 'percentage'
                        ? $subtotal * ($discount->value / 100)
                        : min($discount->value, $subtotal);
                }
            }

            $taxRate = (float) config('ecommerce.tax_rate', 0);
            $taxTotal = ($subtotal - $discountTotal) * $taxRate;

            $total = $subtotal - $discountTotal + $taxTotal;

            /** @var Order $order */
            $order = Order::query()->create([
                'user_id' => $user->id,
                'status' => 'pending',
                'subtotal' => $subtotal,
                'discount_total' => $discountTotal,
                'tax_total' => $taxTotal,
                'total' => $total,
                'currency' => 'USD',
                'shipping_address' => $addresses['shipping'] ?? null,
                'billing_address' => $addresses['billing'] ?? null,
            ]);

            foreach ($items as $cartItem) {
                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $cartItem->product_id,
                    'quantity' => $cartItem->quantity,
                    'unit_price' => $cartItem->unit_price,
                    'total_price' => $cartItem->total_price,
                ]);

                // Decrease stock.
                $cartItem->product->decrement('stock', $cartItem->quantity);
            }

            $this->cartService->clear($cart);

            // Dispatch email notification (queued listener handles queuing).
            app(SendOrderPlacedEmail::class)->handle($order);

            return $order->load(['items.product', 'payment']);
        });
    }

    public function updateStatus(Order $order, string $status): Order
    {
        $allowed = ['pending', 'processing', 'completed', 'cancelled'];

        if (! in_array($status, $allowed, true)) {
            throw new \InvalidArgumentException('Invalid order status.');
        }

        $order->status = $status;
        $order->save();

        return $order->fresh(['items.product', 'payment']);
    }
}

