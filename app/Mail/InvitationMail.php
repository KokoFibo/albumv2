<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class InvitationMail extends Mailable
{
    public function __construct(public string $inviter, public string $link, public int $days) {}

    public function envelope(): Envelope { return new Envelope(subject: 'You are invited to '.config('app.name')); }

    public function content(): Content
    {
        return new Content(view: 'emails.action', with: [
            'title' => 'You are invited',
            'greeting' => 'Hello,',
            'intro' => $this->inviter.' invited you to a private photo album. Create your account with the button below. The invitation is valid for '.$this->days.' days.',
            'button' => 'Accept invitation',
            'link' => $this->link,
            'note' => 'If you were not expecting this invitation, you can ignore this email.',
        ]);
    }
}
