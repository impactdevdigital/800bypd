<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Order receipt. The same email goes to the customer ($forAdmin = false)
 * and, as a new-order alert, to the shop ($forAdmin = true).
 */
class OrderPlaced extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order, public bool $forAdmin = false)
    {
    }

    public function envelope(): Envelope
    {
        $amount = '(₦' . number_format($this->order->total_amount) . ')';
        $subject = match (true) {
            !$this->forAdmin => "Your 800byPD order {$this->order->order_number}",
            $this->order->payment_status === 'paid' => "New order {$this->order->order_number} {$amount}: paid",
            $this->order->payment_status === 'pending_verification' => "Check transfer receipt: new order {$this->order->order_number} {$amount}",
            default => "Awaiting payment: new order {$this->order->order_number} {$amount}",
        };

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.order-placed');
    }
}
