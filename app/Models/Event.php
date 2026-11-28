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
        return $ip ? hash('sha256', config('tapflower.ip_salt').'|'.$ip) : null;
    }
}
