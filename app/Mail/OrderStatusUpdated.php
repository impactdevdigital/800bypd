<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells the customer their order was dispatched, delivered or cancelled.
 * $status is the new order status, or "transfer_rejected" when a bank
 * transfer receipt could not be matched to a payment.
 */
class OrderStatusUpdated extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order, public string $status, public ?string $note = null)
    {
    }

    public function envelope(): Envelope
    {
        $n = $this->order->order_number;

        return new Envelope(subject: match ($this->status) {
            'dispatched' => "Your 800byPD order {$n} is on its way",
            'delivered' => "Your 800byPD order {$n} has been delivered",
            'transfer_rejected' => "We could not confirm the payment for order {$n}",
            default => "Your 800byPD order {$n} has been cancelled",
        });
    }

    public function content(): Content
    {
        return new Content(view: 'emails.order-status');
    }
}
