<?php

namespace App\Mail;

use App\Models\Customer;
use Illuminate\Bus\Queueable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CustomerUdharStatementMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Customer $customer,
        public readonly Collection $creditSales,
        public readonly Collection $payments
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Udhar Khata Statement — {$this->customer->name} ({$this->customer->station->name})",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.customer_udhar_statement',
        );
    }
}
