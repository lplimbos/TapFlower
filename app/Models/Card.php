<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Card extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['checked_at' => 'datetime'];
    }

    /** A card a diner can use: active and placed at a restaurant. */
    public function isLive(): bool
    {
        return $this->status === 'active' && $this->restaurant_id !== null;
    }

    public function restaurant(): BelongsTo { return $this->belongsTo(Restaurant::class); }
    public function waiter(): BelongsTo { return $this->belongsTo(Waiter::class); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function assignments(): HasMany { return $this->hasMany(CardAssignment::class); }

    /**
     * Spare cards: active, with no waiter now or ever. A card that was someone's may have
     * their name printed on it, so it isn't offered to a new waiter.
     */
    public function scopeSpare(Builder $query): void
    {
        $query->where('status', 'active')->whereNull('waiter_id')
            ->whereDoesntHave('assignments', fn ($q) => $q->whereNotNull('waiter_id'));
    }

    /** The assignment that was open at $at (defaults to now): the holder a tap is credited to. */
    public function holderAt(?Carbon $at = null): ?CardAssignment
    {
        $at ??= now();

        return $this->assignments()
            ->where('starts_at', '<=', $at)
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', $at))
            ->latest('starts_at')
            ->first();
    }

    /**
     * Assign to a restaurant (and optionally a waiter and/or branch), closing any open assignment.
     * The branch defaults to the waiter's branch; null means the restaurant's default branch.
     */
    public function assignTo(Restaurant $restaurant, ?Waiter $waiter = null, ?Carbon $at = null, ?Branch $branch = null): CardAssignment
    {
        $at ??= now();
        $branchId = $branch?->id ?? $waiter?->branch_id;
        $this->assignments()->whereNull('ends_at')->update(['ends_at' => $at]);
        $this->update([
            'restaurant_id' => $restaurant->id,
            'branch_id' => $branchId,
            'waiter_id' => $waiter?->id,
            'status' => 'active',
        ]);

        return $this->assignments()->create([
            'restaurant_id' => $restaurant->id,
            'branch_id' => $branchId,
            'waiter_id' => $waiter?->id,
            'starts_at' => $at,
        ]);
    }
}
