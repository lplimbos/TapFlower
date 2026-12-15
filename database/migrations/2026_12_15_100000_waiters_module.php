<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Waiters become a module (App\Support\Modules). Owner decision 2026-12-15: only Tuna Azul has it
    // for now; every other restaurant's cards belong to a branch only. A card held by a waiter at a
    // restaurant without the module goes back to its branch with no waiter: its open assignment is
    // closed and a new one opened, so past visits stay credited to the waiter. Waiters are kept.
    public function up(): void
    {
        $now = now();

        foreach (DB::table('restaurants')->get(['id', 'slug', 'modules']) as $r) {
            $modules = json_decode((string) $r->modules, true);
            $modules = is_array($modules) ? $modules : [];

            if ($r->slug === 'tunaazul') {
                if (! in_array('waiters', $modules, true)) {
                    $modules[] = 'waiters';
                    DB::table('restaurants')->where('id', $r->id)->update(['modules' => json_encode(array_values($modules))]);
                }

                continue;
            }
            if (in_array('waiters', $modules, true)) {
                continue;
            }

            $cards = DB::table('cards')->where('restaurant_id', $r->id)->where('status', 'active')->whereNotNull('waiter_id')->get(['id', 'branch_id']);
            foreach ($cards as $card) {
                DB::table('card_assignments')->where('card_id', $card->id)->whereNull('ends_at')->update(['ends_at' => $now, 'updated_at' => $now]);
                DB::table('card_assignments')->insert([
                    'card_id' => $card->id,
                    'restaurant_id' => $r->id,
                    'branch_id' => $card->branch_id,
                    'waiter_id' => null,
                    'starts_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                DB::table('cards')->where('id', $card->id)->update(['waiter_id' => null, 'updated_at' => $now]);
            }
        }
    }

    // Taking the module back off Tuna Azul is enough; cards moved to their branch stay there (their
    // history is intact, and an agency user can hand them to waiters again).
    public function down(): void
    {
        foreach (DB::table('restaurants')->where('slug', 'tunaazul')->get(['id', 'modules']) as $r) {
            $modules = array_values(array_diff((array) json_decode((string) $r->modules, true), ['waiters']));
            DB::table('restaurants')->where('id', $r->id)->update(['modules' => json_encode($modules)]);
        }
    }
};
