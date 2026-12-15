<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Card;
use App\Models\Restaurant;
use App\Models\Waiter;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Waiters and who holds which card. Every change of holder or branch closes the open
 * card_assignment and opens a new one, so past taps stay credited to whoever held the card then.
 */
class Team
{
    public function addWaiter(Restaurant $restaurant, string $name, ?Branch $branch): Waiter
    {
        $this->sameRestaurant($restaurant, $branch);

        return Waiter::create([
            'restaurant_id' => $restaurant->id,
            'branch_id' => $branch?->id ?? $restaurant->defaultBranch()?->id,
            'name' => trim($name),
            'active' => true,
        ]);
    }

    /**
     * Rename, move to another branch, or (de)activate. Moving a waiter moves the cards they hold;
     * deactivating one hands their cards back to the restaurant with no waiter.
     */
    public function updateWaiter(Waiter $waiter, string $name, ?Branch $branch, bool $active): Waiter
    {
        $restaurant = $waiter->restaurant;
        $this->sameRestaurant($restaurant, $branch);
        $branchId = $branch?->id ?? $waiter->branch_id;

        DB::transaction(function () use ($waiter, $restaurant, $name, $branchId, $active) {
            $moved = ! self::same($branchId, $waiter->branch_id);
            $waiter->update(['name' => trim($name), 'branch_id' => $branchId, 'active' => $active]);

            foreach ($this->cardsHeldBy($waiter) as $card) {
                if (! $active) {
                    $card->assignTo($restaurant, null, branch: $branchId ? Branch::find($branchId) : null);
                } elseif ($moved) {
                    $card->assignTo($restaurant, $waiter);
                }
            }
        });

        return $waiter->refresh();
    }

    /**
     * Give a card to a waiter, or (no waiter) leave it with the restaurant at $branch.
     * No-op when nothing changes, so re-saving a form doesn't split the history.
     */
    public function assignCard(Card $card, Restaurant $restaurant, ?Waiter $waiter, ?Branch $branch = null): Card
    {
        $this->ownCard($restaurant, $card);
        $this->sameRestaurant($restaurant, $branch);
        if ($waiter && (! self::same($waiter->restaurant_id, $restaurant->id) || ! $waiter->active)) {
            throw new InvalidArgumentException('Ese mesero no está activo en este restaurante.');
        }

        $branchId = $waiter ? $waiter->branch_id : ($branch?->id ?? $card->branch_id);
        if ($card->status === 'active' && self::same($card->waiter_id, $waiter?->id) && self::same($card->branch_id, $branchId)) {
            return $card;
        }

        $card->assignTo($restaurant, $waiter, branch: $waiter ? null : ($branchId ? Branch::find($branchId) : null));

        return $card->refresh();
    }

    /** Lost or broken card: it stops opening the page (fallback page instead). History is kept. */
    public function disableCard(Card $card, Restaurant $restaurant): Card
    {
        $this->ownCard($restaurant, $card);
        DB::transaction(function () use ($card) {
            $card->assignments()->whereNull('ends_at')->update(['ends_at' => now()]);
            $card->update(['status' => 'disabled', 'waiter_id' => null]);
        });

        return $card->refresh();
    }

    /** Back in use, with the restaurant and no waiter. */
    public function enableCard(Card $card, Restaurant $restaurant): Card
    {
        $this->ownCard($restaurant, $card);
        $card->assignTo($restaurant, null, branch: $card->branch_id ? Branch::find($card->branch_id) : null);

        return $card->refresh();
    }

    /**
     * The restaurant no longer has the waiters module: every card a waiter holds goes back to the
     * waiter's branch with no waiter. Assignments are closed and reopened, so past visits stay
     * credited to the waiter; the waiters themselves are kept, ready if the module comes back.
     *
     * @return int cards moved
     */
    public function releaseWaiterCards(Restaurant $restaurant): int
    {
        $cards = Card::where('restaurant_id', $restaurant->id)->where('status', 'active')->whereNotNull('waiter_id')->get();

        DB::transaction(function () use ($cards, $restaurant) {
            foreach ($cards as $card) {
                $card->assignTo($restaurant, null, branch: $card->branch_id ? Branch::find($card->branch_id) : null);
            }
        });

        return $cards->count();
    }

    /** @return \Illuminate\Support\Collection<int, Card> */
    public function cardsHeldBy(Waiter $waiter)
    {
        return Card::where('waiter_id', $waiter->id)->where('status', 'active')->get();
    }

    /** IDs compared as integers (drivers differ on int vs string); null only equals null. */
    private static function same(mixed $a, mixed $b): bool
    {
        return $a === null || $b === null ? $a === $b : (int) $a === (int) $b;
    }

    private function ownCard(Restaurant $restaurant, Card $card): void
    {
        if (! self::same($card->restaurant_id, $restaurant->id)) {
            throw new InvalidArgumentException("La tarjeta {$card->code} no es de {$restaurant->name}.");
        }
    }

    private function sameRestaurant(Restaurant $restaurant, ?Branch $branch): void
    {
        if ($branch && ! self::same($branch->restaurant_id, $restaurant->id)) {
            throw new InvalidArgumentException('Esa sucursal no es de este restaurante.');
        }
    }
}
