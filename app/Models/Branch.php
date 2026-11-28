<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Branch extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'address' => 'array',
            'links' => 'array',
            'is_default' => 'boolean',
            'active' => 'boolean',
        ];
    }

    public function restaurant(): BelongsTo { return $this->belongsTo(Restaurant::class); }
    public function waiters(): HasMany { return $this->hasMany(Waiter::class); }

    /** This branch's own review links, without empty entries. @return array<string, string> */
    public function ownReviewLinks(): array
    {
        return array_filter((array) ($this->links['reviews'] ?? []), fn ($url) => is_string($url) && $url !== '');
    }

    public function directionsUrl(): ?string
    {
        $url = $this->links['directions'] ?? null;

        return is_string($url) && $url !== '' ? $url : null;
    }
}
