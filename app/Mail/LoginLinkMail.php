<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** A user's personal sign-in link for the TapFlower admin. */
class LoginLinkMail extends Mailable
{
    public function __construct(public User $user, public string $link) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Su acceso a TapFlower');
    }

    public function content(): Content
    {
        return new Content(text: 'mail.login-link-text', with: [
            'name' => $this->user->name,
            'link' => $this->link,
            'restaurants' => $this->user->restaurants()->orderBy('name')->pluck('name')->all(),
        ]);
    }
}
