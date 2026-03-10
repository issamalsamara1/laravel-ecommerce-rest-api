<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OrderPlaced extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly Order $order,
    ) {
    }

    public function build(): self
    {
        return $this->subject('Your order has been placed')
            ->view('emails.orders.placed')
            ->with([
                'order' => $this->order,
            ]);
    }
}

