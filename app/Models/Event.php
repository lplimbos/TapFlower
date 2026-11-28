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
}
