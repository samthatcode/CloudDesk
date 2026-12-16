<?php

namespace App\Mail;

use App\Models\Customer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CustomerLoginLinkMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Customer $customer,
        public string $link,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Your {$this->customer->organization->name} support portal login link",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.customer-login-link',
            with: [
                'organizationName' => $this->customer->organization->name,
                'link' => $this->link,
            ],
        );
    }
}
