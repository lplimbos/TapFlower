<?php

namespace App\Support;

/**
 * Card short codes and the URLs printed/written on cards.
 *
 * A card has one code and two URLs that differ only in a marker:
 *   chip (NFC): https://tap.marketingsunflower.com/c/K7Q2MX?n
 *   QR:         https://tap.marketingsunflower.com/c/K7Q2MX?q
 * so reports can tell taps from scans. A card link with no marker counts as a chip tap: some
 * chips were written and locked without the ?n (owner decision 2026-12-23), and hardly anyone
 * types a card link by hand.
 */
final class CardCode
{
    /** No lookalikes: no 0/O, 1/I/L. */
    public const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public const LENGTH = 6;

    public const SOURCE_NFC = 'nfc';
    public const SOURCE_QR = 'qr';

    private const MARKERS = [self::SOURCE_NFC => 'n', self::SOURCE_QR => 'q'];

    public static function generate(): string
    {
        $code = '';
        $max = strlen(self::ALPHABET) - 1;
        for ($i = 0; $i < self::LENGTH; $i++) {
            $code .= self::ALPHABET[random_int(0, $max)];
        }

        return $code;
    }

    /** Uppercase + trim; null when it isn't a well-formed code. */
    public static function normalize(?string $code): ?string
    {
        $code = strtoupper(trim((string) $code));

        return self::isValid($code) ? $code : null;
    }

    public static function isValid(string $code): bool
    {
        return strlen($code) === self::LENGTH
            && strspn($code, self::ALPHABET) === self::LENGTH;
    }

    /** Base URL printed on cards. Always the production domain: cards are permanent. */
    public static function baseUrl(): string
    {
        return rtrim((string) config('tapflower.card_base_url'), '/');
    }

    public static function url(string $code, string $source): string
    {
        return self::baseUrl().'/c/'.$code.'?'.self::MARKERS[$source];
    }

    public static function nfcUrl(string $code): string
    {
        return self::url($code, self::SOURCE_NFC);
    }

    public static function qrUrl(string $code): string
    {
        return self::url($code, self::SOURCE_QR);
    }

    /** What opened /c/{code}: qr with the ?q marker, otherwise nfc (with ?n, or with no marker). */
    public static function sourceFromQuery(array $query): string
    {
        foreach (self::MARKERS as $source => $marker) {
            if (array_key_exists($marker, $query)) {
                return $source;
            }
        }

        return self::SOURCE_NFC;
    }
}
