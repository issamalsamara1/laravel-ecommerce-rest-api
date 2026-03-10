<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OrderStatusUpdated extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly Order $order,
    ) {
    }

    public function build(): self
    {
        return $this->subject('Your order status has been updated')
            ->view('emails.orders.status-updated')
            ->with([
                'order' => $this->order,
            ]);
    }
}

