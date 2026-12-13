<?php

namespace App\Services;

use App\Http\Middleware\AdminKey;
use App\Mail\LoginCodeMail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpFoundation\Cookie as SymfonyCookie;

/**
 * Admin sign-in, two steps:
 *  1. something only the user knows: their password (or, for the super-admin, the key link);
 *  2. something only they have: a 6-digit code emailed to them, unless this browser is a
 *     trusted device (the user ticked "confiar en este dispositivo" within the last 30 days).
 *
 * The pending sign-in lives in the server-side session (only an HMAC of the code), expires
 * after CODE_MINUTES, allows CODE_ATTEMPTS tries and is used once. A completed sign-in stores
 * the user's auth_epoch in the session; AdminKey ends sessions whose epoch is out of date
 * (password changed, "cerrar sesiones", deactivated, new invitation) or older than MAX_HOURS.
 * Trusted-device cookies are bound to the user, the epoch and the password hash, so the same
 * events revoke them.
 */
class SignIn
{
    public const PENDING = 'signin.pending';
    public const EPOCH = 'auth.epoch';
    public const AT = 'auth.at';

    public const CODE_MINUTES = 10;
    public const CODE_ATTEMPTS = 5;
    public const CODE_RESENDS = 3;
    public const RESEND_SECONDS = 60;
    public const TRUST_DAYS = 30;
    public const MAX_HOURS = 12;          // a session ends this long after sign-in, used or not
    public const DEVICE_COOKIE = 'tf_device';

    /** A bcrypt hash of a random string: checked when the email is unknown, so timing doesn't tell. */
    private const DUMMY_HASH = '$2y$12$9C9uDB30trBG0gXq5aF2b.OPMO1Sf.pC8hJFVUrrsqcc96ZMHX61W';

    /** Email + password. Returns the user, or null (same answer for unknown email or bad password). */
    public function checkPassword(string $email, string $password): ?User
    {
        $user = User::where('email', strtolower(trim($email)))->first();
        $hash = $user?->hasPassword() ? $user->password : self::DUMMY_HASH;
        $ok = Hash::check($password, $hash);
        if (! $ok || ! $user || ! $user->active || ! $user->hasPassword()) {
            return null;
        }
        if (Hash::needsRehash($user->password)) {
            $user->forceFill(['password' => $password])->save();
        }

        return $user;
    }

    /**
     * First factor passed: finish at once on a trusted device, otherwise email a code.
     * Returns true when signed in, false when a code was sent.
     */
    public function start(Request $request, User $user, string $method): bool
    {
        if ($this->trusted($request, $user)) {
            $this->complete($request, $user, $method);

            return true;
        }

        $request->session()->regenerate();   // new id before anything sensitive goes in
        $this->sendCode($request, $user, $method, 0);

        return false;
    }

    public function pending(Request $request): ?array
    {
        $p = $request->session()->get(self::PENDING);
        if (! is_array($p) || ($p['expires'] ?? 0) < now()->getTimestamp()) {
            return null;
        }

        return $p;
    }

    public function pendingUser(Request $request): ?User
    {
        $p = $this->pending($request);
        $user = $p ? User::find($p['user']) : null;

        return $user && $user->active && (int) $user->auth_epoch === $p['epoch'] ? $user : null;
    }

    /** Sends a fresh code for the pending sign-in. False when the resend limits say no. */
    public function resend(Request $request): bool
    {
        $p = $this->pending($request);
        $user = $this->pendingUser($request);
        if (! $p || ! $user || $p['resends'] >= self::CODE_RESENDS || now()->getTimestamp() - $p['sent'] < self::RESEND_SECONDS) {
            return false;
        }
        $this->sendCode($request, $user, $p['method'], $p['resends'] + 1);

        return true;
    }

    /** 'ok' (signed in), 'wrong' (try again), or 'expired' (start over). */
    public function verify(Request $request, string $code, bool $trust): string
    {
        $p = $this->pending($request);
        $user = $this->pendingUser($request);
        if (! $p || ! $user || $p['attempts'] >= self::CODE_ATTEMPTS) {
            $request->session()->forget(self::PENDING);

            return 'expired';
        }

        $code = preg_replace('/\D/', '', $code);
        if (! hash_equals($p['hash'], $this->codeHash($code, $p['user'], $p['nonce']))) {
            $p['attempts']++;
            $request->session()->put(self::PENDING, $p);

            return $p['attempts'] >= self::CODE_ATTEMPTS ? 'expired' : 'wrong';
        }

        $this->complete($request, $user, $p['method']);
        if ($trust) {
            Cookie::queue($this->trustCookie($user));
        }

        return 'ok';
    }

    /** Signs the user in: new session id, epoch and time stamped, pending step gone. */
    public function complete(Request $request, User $user, string $method): void
    {
        $theme = $request->session()->get('login.theme');
        $intended = $request->session()->get('url.intended');
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Auth::login($user);
        $request->session()->put([self::EPOCH => (int) $user->auth_epoch, self::AT => now()->getTimestamp()]);
        if ($method === 'key') {
            $request->session()->put(AdminKey::SESSION, hash('sha256', (string) config('tapflower.admin_key')));
        }
        if ($theme) {
            $request->session()->put('login.theme', $theme);
        }
        if (is_string($intended)) {
            $request->session()->put('url.intended', $intended);
        }
        $user->forceFill(['last_login_at' => now()])->save();
    }

    /** Is this browser a trusted device of $user? */
    public function trusted(Request $request, User $user): bool
    {
        $raw = $request->cookie(self::DEVICE_COOKIE);
        if (! is_string($raw) || substr_count($raw, '|') !== 2) {
            return false;
        }
        [$id, $until, $mac] = explode('|', $raw);

        return (int) $id === $user->id && (int) $until > now()->getTimestamp()
            && hash_equals($this->deviceMac($user, (int) $until), $mac);
    }

    public function trustCookie(User $user): SymfonyCookie
    {
        $until = now()->getTimestamp() + self::TRUST_DAYS * 86400;

        // Encrypted by EncryptCookies; HttpOnly, Secure on https, SameSite=Lax.
        return Cookie::make(self::DEVICE_COOKIE, $user->id.'|'.$until.'|'.$this->deviceMac($user, $until),
            self::TRUST_DAYS * 24 * 60, '/', null, request()->isSecure() || config('session.secure'), true, false, 'lax');
    }

    private function deviceMac(User $user, int $until): string
    {
        return hash_hmac('sha256', implode('|', ['device', $user->id, $until, (int) $user->auth_epoch, (string) $user->password]), $this->secret());
    }

    private function sendCode(Request $request, User $user, string $method, int $resends): void
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $nonce = bin2hex(random_bytes(16));
        $request->session()->put(self::PENDING, [
            'user' => $user->id, 'epoch' => (int) $user->auth_epoch, 'method' => $method,
            'nonce' => $nonce, 'hash' => $this->codeHash($code, $user->id, $nonce),
            'expires' => now()->getTimestamp() + self::CODE_MINUTES * 60, 'sent' => now()->getTimestamp(), 'attempts' => 0, 'resends' => $resends,
        ]);

        Mail::to($user->email)->send(new LoginCodeMail($user, $code, (string) $request->userAgent()));
    }

    private function codeHash(string $code, int $userId, string $nonce): string
    {
        return hash_hmac('sha256', 'code|'.$userId.'|'.$nonce.'|'.$code, $this->secret());
    }

    private function secret(): string
    {
        return (string) config('app.key');
    }

    /** Pending sign-in of the email shown on the code form, masked: j•••@gmail.com. */
    public static function maskEmail(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return mb_substr($local, 0, 1).'•••@'.$domain;
    }
}
