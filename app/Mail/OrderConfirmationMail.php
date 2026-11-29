<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Sent synchronously from SendOrderConfirmationEmail, which is the queued unit of work.
 */
class OrderConfirmationMail extends Mailable
{
    public function __construct(public readonly Order $order)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Order #{$this->order->id} confirmation");
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.orders.confirmation',
            with: [
                'order' => $this->order,
                'customerName' => $this->order->user->name,
            ],
        );
    }
}
