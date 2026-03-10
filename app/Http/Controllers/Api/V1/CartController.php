<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CartItemResource;
use App\Models\CartItem;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class CartController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
    ) {
    }

    public function index(Request $request): ResourceCollection
    {
        $cart = $this->cartService->getOrCreateCart($request->user());
        $items = $this->cartService->items($cart);

        return CartItemResource::collection($items->load('product.category', 'product.tags', 'product.images'));
    }

    public function store(Request $request, Product $product): JsonResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $cart = $this->cartService->getOrCreateCart($request->user());
        $item = $this->cartService->addItem($cart, $product, $validated['quantity']);

        return (new CartItemResource($item->load('product')))
            ->response()
            ->setStatusCode(201);
    }

    public function update(Request $request, CartItem $cartItem): CartItemResource
    {
        $this->authorizeItem($request, $cartItem);

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0'],
        ]);

        $this->cartService->updateItemQuantity($cartItem, $validated['quantity']);

        return new CartItemResource($cartItem->fresh('product'));
    }

    public function destroy(Request $request, CartItem $cartItem): JsonResponse
    {
        $this->authorizeItem($request, $cartItem);

        $this->cartService->removeItem($cartItem);

        return response()->json([], 204);
    }

    public function clear(Request $request): JsonResponse
    {
        $cart = $this->cartService->getOrCreateCart($request->user());
        $this->cartService->clear($cart);

        return response()->json([], 204);
    }

    private function authorizeItem(Request $request, CartItem $cartItem): void
    {
        if ($cartItem->cart->user_id !== $request->user()->id) {
            abort(403, 'You are not allowed to modify this cart item.');
        }
    }
}

