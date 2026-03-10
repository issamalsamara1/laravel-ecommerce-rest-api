<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Stripe\StripeClient;

class PaymentService
{
    private StripeClient $stripe;

    public function __construct()
    {
        $this->stripe = new StripeClient(config('services_payments.stripe.secret'));
    }

    public function createPaymentIntent(Order $order): Payment
    {
        $intent = $this->stripe->paymentIntents->create([
            'amount' => (int) round($order->total * 100),
            'currency' => strtolower($order->currency),
            'metadata' => [
                'order_id' => $order->id,
            ],
        ]);

        /** @var Payment $payment */
        $payment = Payment::query()->create([
            'order_id' => $order->id,
            'provider' => 'stripe',
            'provider_payment_id' => $intent->id,
            'status' => $intent->status,
            'amount' => $order->total,
            'currency' => $order->currency,
            'payload' => $intent->toArray(),
        ]);

        return $payment;
    }

    public function markSucceeded(Payment $payment, array $payload): void
    {
        $payment->status = 'succeeded';
        $payment->payload = $payload;
        $payment->save();

        $payment->order->update(['status' => 'completed']);
    }

    public function markFailed(Payment $payment, array $payload): void
    {
        $payment->status = 'failed';
        $payment->payload = $payload;
        $payment->save();

        $payment->order->update(['status' => 'cancelled']);
    }
}

