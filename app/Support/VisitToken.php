<?php

namespace App\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Encrypted token embedded in each tap page. It says which restaurant, branch, card and waiter
 * (at tap time) the visit belongs to and which survey questions were shown, so answers can be
 * recorded without a session cookie and without trusting anything else the browser sends.
 */
final class VisitToken
{
    public const MAX_AGE = 12 * 3600;

    /** A new visit id (also stored on the visit's events and answers). */
    public static function newSessionId(): string
    {
        return bin2hex(random_bytes(16));
    }

    /** @param array{r: int, b: ?int, c: ?int, w: ?int, q: list<int>, l: string, sid?: string} $visit */
    public static function issue(array $visit): string
    {
        return Crypt::encryptString(json_encode($visit + [
            'sid' => self::newSessionId(),
            't' => now()->getTimestamp(),
        ]));
    }

    /** @return array{r: int, b: ?int, c: ?int, w: ?int, q: list<int>, l: string, sid: string, t: int}|null */
    public static function read(?string $token): ?array
    {
        if (! is_string($token) || $token === '' || strlen($token) > 4096) {
            return null;
        }
        try {
            $data = json_decode(Crypt::decryptString($token), true);
        } catch (DecryptException) {
            return null;
        }
        if (! is_array($data) || ! isset($data['r'], $data['sid'], $data['t']) || now()->getTimestamp() - (int) $data['t'] > self::MAX_AGE) {
            return null;
        }
        $data['q'] = array_map('intval', (array) ($data['q'] ?? []));

        return $data;
    }
}
