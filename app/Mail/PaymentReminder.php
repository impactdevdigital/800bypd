<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Reminder for an online order whose payment was never completed. */
class PaymentReminder extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order, public int $reminderNumber = 1)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->reminderNumber > 1
            ? "Reminder: your 800byPD order {$this->order->order_number} is still waiting"
            : "Your 800byPD order is waiting: complete your payment");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.payment-reminder');
    }
}
