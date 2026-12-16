<?php

namespace App\Mail;

use App\Models\OrganizationUser;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrganizationInviteMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Sent synchronously (not queued) — QUEUE_CONNECTION is redis in this app, and an invite
     * with no queue worker running would otherwise just sit unsent with no visible error.
     */
    public function __construct(
        public OrganizationUser $membership,
        public string $link,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "You're invited to join {$this->membership->organization->name} on CloudDesk",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.organization-invite',
            with: [
                'organizationName' => $this->membership->organization->name,
                'inviterName' => $this->membership->invitedBy?->name ?? 'A teammate',
                'link' => $this->link,
            ],
        );
    }
}
