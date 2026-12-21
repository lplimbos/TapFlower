<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    public $timestamps = false;
    protected $guarded = [];

    protected function casts(): array
    {
        return ['meta' => 'array', 'occurred_at' => 'datetime'];
    }

    /** Salted hash of the visitor IP. The raw IP is never stored. */
    public static function hashIp(?string $ip): ?string
    {
        if (! $ip) {
            return null;
        }

        $salt = (string) config('tapflower.ip_salt');
        if ($salt === '') {
            throw new \RuntimeException('tapflower.ip_salt is empty; set TAPFLOWER_IP_SALT or APP_KEY. Refusing to hash IPs unsalted.');
        }

        return hash('sha256', $salt.'|'.$ip);
    }

    /**
     * Salted hash of the tap page's anonymous phone id (a random value the page keeps in the
     * phone's browser storage). Null for anything that isn't 32 hex characters.
     */
    public static function hashDevice(mixed $id): ?string
    {
        return is_string($id) && preg_match('/^[a-f0-9]{32}$/', $id) ? self::hashIp('device|'.$id) : null;
    }

    /** Salted hash of IP + browser: "the same phone" for collapsing duplicate taps. Never reversible. */
    public static function hashVisitor(?string $ip, ?string $userAgent): ?string
    {
        return $ip ? self::hashIp($ip.'|'.substr((string) $userAgent, 0, 300)) : null;
    }
}
