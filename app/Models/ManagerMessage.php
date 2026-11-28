<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ManagerMessage extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['alerted_at' => 'datetime', 'handled_at' => 'datetime'];
    }

    public function restaurant(): BelongsTo { return $this->belongsTo(Restaurant::class); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function waiter(): BelongsTo { return $this->belongsTo(Waiter::class); }
}
