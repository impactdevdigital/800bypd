<?php

namespace App\Mail;

use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Sent once, when an order's payment is confirmed (Paystack or an approved
 * bank transfer). Goes to the customer, and as an alert to the shop.
 */
class PaymentConfirmed extends OrderPlaced
{
    public function envelope(): Envelope
    {
        $subject = $this->forAdmin
            ? "Payment received: order {$this->order->order_number} (₦" . number_format($this->order->total_amount) . ')'
            : "Payment confirmed for your 800byPD order {$this->order->order_number}";

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.order-placed', with: ['paymentConfirmed' => true]);
    }
}
