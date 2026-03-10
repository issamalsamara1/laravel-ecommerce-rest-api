<?php

namespace App\Listeners;

use App\Mail\OrderPlaced;
use App\Models\Order;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Mail;

class SendOrderPlacedEmail implements ShouldQueue
{
    use InteractsWithQueue;

    public function handle(Order $order): void
    {
        Mail::to($order->user->email)->queue(new OrderPlaced($order));
    }
}

