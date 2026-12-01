<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class EmailChangeMail extends Mailable
{
    public function __construct(public string $name, public string $link) {}

    public function envelope(): Envelope { return new Envelope(subject: 'Confirm your new email address'); }

    public function content(): Content
    {
        return new Content(view: 'emails.action', with: [
            'title' => 'Confirm your new email',
            'greeting' => 'Hi '.$this->name.',',
            'intro' => 'Confirm that this address should be used to sign in to '.config('app.name').'. The link works for 60 minutes.',
            'button' => 'Confirm email address',
            'link' => $this->link,
            'note' => 'If you did not request this change, ignore this email and your address will stay the same.',
        ]);
    }
}
