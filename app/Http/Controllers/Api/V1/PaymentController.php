<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService,
    ) {
    }

    public function createIntent(Request $request, Order $order): JsonResponse
    {
        if ($order->user_id !== $request->user()->id && ! $request->user()->isAdmin()) {
            abort(403, 'You are not allowed to pay for this order.');
        }

        $payment = $this->paymentService->createPaymentIntent($order);

        return response()->json([
            'payment_id' => $payment->id,
            'provider' => $payment->provider,
            'provider_payment_id' => $payment->provider_payment_id,
            'amount' => $payment->amount,
            'currency' => $payment->currency,
            'status' => $payment->status,
        ], Response::HTTP_CREATED);
    }

    public function stripeWebhook(Request $request): JsonResponse
    {
        $signature = $request->header('Stripe-Signature');
        $secret = config('services_payments.stripe.webhook_secret');

        try {
            $event = \Stripe\Webhook::constructEvent(
                $request->getContent(),
                $signature,
                $secret
            );
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Invalid payload.'], Response::HTTP_BAD_REQUEST);
        }

        $type = $event->type ?? null;
        $object = $event->data->object ?? null;

        if (! $object || ! isset($object->id)) {
            return response()->json([], Response::HTTP_OK);
        }

        /** @var Payment|null $payment */
        $payment = Payment::query()
            ->where('provider', 'stripe')
            ->where('provider_payment_id', $object->id)
            ->first();

        if (! $payment) {
            return response()->json([], Response::HTTP_OK);
        }

        $payload = $object->toArray();

        if ($type === 'payment_intent.succeeded') {
            $this->paymentService->markSucceeded($payment, $payload);
        } elseif ($type === 'payment_intent.payment_failed') {
            $this->paymentService->markFailed($payment, $payload);
        }

        return response()->json([], Response::HTTP_OK);
    }
}

