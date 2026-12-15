<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Services\Team;
use App\Support\Modules;
use Illuminate\Http\Request;

/** /admin/modulos (Marketing Sunflower only): which modules each restaurant has. */
class ModulesController extends Controller
{
    public function index()
    {
        return view('admin.modules', [
            'restaurants' => Restaurant::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Restaurant $restaurant, Team $team)
    {
        $data = $request->validate([
            'modules' => ['nullable', 'array'],
            'modules.*' => ['string', 'in:'.implode(',', Modules::keys())],
        ]);
        $modules = array_values(array_intersect(Modules::keys(), (array) ($data['modules'] ?? [])));
        $before = Modules::granted($restaurant);

        // A page module that is newly granted shows on the page right away (at the end); one that is
        // taken away leaves the owner's list too. The page needs at least one block, so a restaurant
        // left without page modules keeps its list (TapPage shows none of them anyway).
        $blocks = array_values(array_intersect((array) ($restaurant->enabled_blocks ?: Modules::pageKeys()), $modules));
        foreach (array_diff($modules, $before) as $added) {
            if (in_array($added, Modules::pageKeys(), true) && ! in_array($added, $blocks, true)) {
                $blocks[] = $added;
            }
        }

        $restaurant->update([
            'modules' => $modules,
            'enabled_blocks' => $blocks ?: $restaurant->enabled_blocks,
        ]);

        // Without the waiters module, cards belong to their branch only.
        $released = in_array('waiters', $before, true) && ! in_array('waiters', $modules, true)
            ? $team->releaseWaiterCards($restaurant) : 0;

        $added = array_map([Modules::class, 'label'], array_diff($modules, $before));
        $removed = array_map([Modules::class, 'label'], array_diff($before, $modules));
        $what = array_filter([
            $added ? 'activado: '.implode(', ', $added) : null,
            $removed ? 'quitado: '.implode(', ', $removed) : null,
            $released ? "{$released} tarjeta(s) de meseros quedaron solo con su sucursal" : null,
        ]);

        return back()->with('status', "{$restaurant->name}: ".($what ? implode('; ', $what) : 'sin cambios').'.');
    }
}
