<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** A one-time link to create the password (invitation) or to reset it ($reset). */
class LoginLinkMail extends Mailable
{
    public function __construct(public User $user, public string $link, public bool $reset = false) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->reset ? 'Cambiar su contraseña de TapFlower' : 'Su acceso a TapFlower');
    }

    public function content(): Content
    {
        return new Content(text: 'mail.login-link-text', with: [
            'name' => $this->user->name,
            'link' => $this->link,
            'reset' => $this->reset,
            'valid' => $this->reset ? User::RESET_MINUTES.' minutos' : (User::INVITE_HOURS / 24).' días',
            'login' => \App\Support\AppUrl::route('login'),
            'email' => $this->user->email,
            'restaurants' => $this->user->restaurants()->orderBy('name')->pluck('name')->all(),
        ]);
    }
}
