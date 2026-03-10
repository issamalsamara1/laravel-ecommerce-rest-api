<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {
    }

    public function index(Request $request): ResourceCollection
    {
        $orders = $this->orderService->listForUser($request->user());

        return OrderResource::collection($orders->load('items.product', 'payment'));
    }

    public function show(Request $request, Order $order): OrderResource
    {
        if (! $request->user()->isAdmin() && $order->user_id !== $request->user()->id) {
            abort(403, 'You are not allowed to view this order.');
        }

        return new OrderResource($order->load('items.product', 'payment'));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'discount_code' => ['nullable', 'string'],
            'shipping' => ['nullable', 'array'],
            'billing' => ['nullable', 'array'],
        ]);

        $order = $this->orderService->createFromCart(
            $request->user(),
            $validated['discount_code'] ?? null,
            [
                'shipping' => $validated['shipping'] ?? null,
                'billing' => $validated['billing'] ?? null,
            ]
        );

        return (new OrderResource($order))
            ->response()
            ->setStatusCode(201);
    }

    public function updateStatus(Request $request, Order $order): OrderResource
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Only admins may change order status.');
        }

        $validated = $request->validate([
            'status' => ['required', 'string'],
        ]);

        $updated = $this->orderService->updateStatus($order, $validated['status']);

        return new OrderResource($updated);
    }
}

