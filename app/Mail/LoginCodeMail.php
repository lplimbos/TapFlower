<?php

namespace App\Mail;

use App\Models\User;
use App\Services\SignIn;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** The 6-digit code for the second sign-in step. */
class LoginCodeMail extends Mailable
{
    public function __construct(public User $user, public string $code, public string $device = '') {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Su código de TapFlower: {$this->code}");
    }

    public function content(): Content
    {
        return new Content(text: 'mail.login-code-text', with: [
            'name' => $this->user->name,
            'code' => $this->code,
            'minutes' => SignIn::CODE_MINUTES,
            'device' => self::describe($this->device),
            'when' => now('America/Mexico_City')->locale('es')->isoFormat('D MMM YYYY, HH:mm'),
        ]);
    }

    /** "Chrome en Android", "Safari en iPhone"… from the browser string; '' if unknown. */
    public static function describe(string $ua): string
    {
        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/') => 'Opera',
            str_contains($ua, 'Firefox/') || str_contains($ua, 'FxiOS') => 'Firefox',
            str_contains($ua, 'Chrome/') || str_contains($ua, 'CriOS') => 'Chrome',
            str_contains($ua, 'Safari/') => 'Safari',
            default => '',
        };
        $os = match (true) {
            str_contains($ua, 'iPhone') => 'iPhone',
            str_contains($ua, 'iPad') => 'iPad',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Mac OS X') => 'Mac',
            str_contains($ua, 'Linux') => 'Linux',
            default => '',
        };

        return trim($browser.($browser && $os ? ' en ' : '').$os);
    }
}
