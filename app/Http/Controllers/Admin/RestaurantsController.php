<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Event;
use App\Models\ManagerMessage;
use App\Models\Restaurant;
use App\Models\SurveyTemplate;
use App\Support\Theme;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Super-admin: every restaurant on the system, and adding a new one. */
class RestaurantsController extends Controller
{
    /** Paths that already mean something at the top level, so they can't be a restaurant's link. */
    /** foodpark / tuktuk: static pages of the old tap site, copied into public/ at go-live (a real folder wins over a route). */
    /** Words the app's own routes and files use: never a restaurant slug. */
    public const ROUTE_WORDS = ['admin', 'c', 's', 'entrar', 'privacidad', 'brand', 'storage', 'staging', 'up', 'build', 'api', 'index', 'robots', 'favicon'];

    /** Not offered in "Nuevo restaurante": route words plus slugs kept for our own samples (created from their seed files). */
    public const RESERVED = [...self::ROUTE_WORDS, 'foodpark', 'tuktuk'];

    public function index()
    {
        $since = now()->subDays(7);
        $restaurants = Restaurant::orderBy('name')->get();
        $ids = $restaurants->pluck('id');

        return view('admin.restaurants', [
            'restaurants' => $restaurants,
            'visits' => Event::whereIn('restaurant_id', $ids)->whereIn('type', ['tap', 'scan', 'visit'])
                ->where('occurred_at', '>=', $since)->groupBy('restaurant_id')->selectRaw('restaurant_id, count(*) as n')->pluck('n', 'restaurant_id'),
            'pending' => ManagerMessage::whereIn('restaurant_id', $ids)->whereNull('handled_at')
                ->groupBy('restaurant_id')->selectRaw('restaurant_id, count(*) as n')->pluck('n', 'restaurant_id'),
            'users' => DB::table('restaurant_user')->whereIn('restaurant_id', $ids)
                ->groupBy('restaurant_id')->selectRaw('restaurant_id, count(*) as n')->pluck('n', 'restaurant_id'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'min:2', 'max:40', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique('restaurants', 'slug'), Rule::notIn(self::RESERVED),
                // Any file or folder in public/ would be served instead of the restaurant's page.
                fn ($attr, $value, $fail) => is_string($value) && file_exists(public_path($value)) ? $fail('Ese enlace está reservado; elija otro.') : null],
            'alert_email' => ['nullable', 'email', 'max:200'],
        ], [
            'slug.regex' => 'El enlace solo puede llevar minúsculas, números y guiones (por ejemplo «tunaazul»).',
            'slug.unique' => 'Ya hay un restaurante con ese enlace.',
            'slug.not_in' => 'Ese enlace está reservado; elija otro.',
        ], ['slug' => 'enlace', 'name' => 'nombre']);

        $restaurant = DB::transaction(function () use ($data) {
            $branding = Theme::starter($data['name']);
            $restaurant = Restaurant::create([
                'slug' => $data['slug'],
                'name' => $data['name'],
                'branding' => $branding,
                'branding_original' => $branding,
                'enabled_blocks' => ['menu', 'survey', 'reviews', 'branches'],
                'modules' => ['menu', 'survey', 'reviews', 'branches'],   // more in Agencia → Módulos
                'links' => ['menu' => null, 'social' => [], 'wifi' => ['enabled' => false, 'ssid' => null, 'password' => null]],
                'texts' => [],
                'default_locale' => 'es',
                'locales' => ['es', 'en'],
                'timezone' => 'America/Mexico_City',
                'survey_settings' => ['mode' => 'rotate', 'percent' => 100, 'comment' => false],
                'alert_email' => $data['alert_email'] ?? null,
            ]);
            Branch::create(['restaurant_id' => $restaurant->id, 'slug' => 'principal', 'name' => $data['name'], 'is_default' => true, 'position' => 0]);
            SurveyTemplate::where('key', 'default')->first()?->copyTo($restaurant);

            return $restaurant;
        });

        return redirect()->route('admin.page', $restaurant)
            ->with('status', "Se creó {$restaurant->name} con un diseño inicial. Complete la página, las sucursales y el diseño.");
    }
}
