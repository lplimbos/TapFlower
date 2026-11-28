<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Same-day alert to the restaurant: low rating(s) and/or a "tell the manager" message from one visit. */
class VisitAlert extends Mailable
{
    public function __construct(public array $alert) {}

    public function subjectLine(): string
    {
        $parts = [];
        if ($this->alert['low']) {
            $parts[] = 'Calificación baja '.min(array_column($this->alert['low'], 'score')).'/5';
        }
        if ($this->alert['messages']) {
            $parts[] = 'Mensaje para el gerente';
        }

        return implode(' · ', array_filter([$this->alert['restaurant'], $this->alert['branch'], implode(' + ', $parts)]));
    }

    public function envelope(): Envelope
    {
        // If the diner left an email, replying goes straight to them.
        $replyTo = collect($this->alert['messages'])->pluck('email')->filter()->first();

        return new Envelope(subject: $this->subjectLine(), replyTo: $replyTo ? [$replyTo] : []);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.visit-alert', text: 'mail.visit-alert-text');
    }
}
