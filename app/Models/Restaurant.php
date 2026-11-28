<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Restaurant extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'branding' => 'array',
            'enabled_blocks' => 'array',
            'links' => 'array',
            'locales' => 'array',
            'active' => 'boolean',
        ];
    }

    public function waiters(): HasMany { return $this->hasMany(Waiter::class); }
    public function cards(): HasMany { return $this->hasMany(Card::class); }
    public function questions(): HasMany { return $this->hasMany(SurveyQuestion::class); }
}
