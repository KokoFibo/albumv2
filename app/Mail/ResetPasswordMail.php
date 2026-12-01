<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ResetPasswordMail extends Mailable
{
    public function __construct(public User $user, public string $link) {}

    public function envelope(): Envelope { return new Envelope(subject: 'Reset your '.config('app.name').' password'); }

    public function content(): Content
    {
        return new Content(view: 'emails.action', with: [
            'title' => 'Reset your password',
            'greeting' => 'Hi '.$this->user->name.',',
            'intro' => 'We received a request to reset your password. This link works for 60 minutes.',
            'button' => 'Choose a new password',
            'link' => $this->link,
            'note' => 'If you did not ask for this, you can ignore this email. Your password stays the same.',
        ]);
    }
}
