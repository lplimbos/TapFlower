<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Modules (App\Support\Modules): which parts of TapFlower each restaurant has. Marketing Sunflower
    // grants them in /admin/modulos; the owner turns the page ones on/off and orders them in Contenido.
    // content_edited_at: set when the menu or events are edited in the admin, so `tap:import --update`
    // leaves that content alone unless told to overwrite it.
    public function up(): void
    {
        Schema::table('restaurants', function (Blueprint $t) {
            $t->json('modules')->nullable()->after('enabled_blocks');
            $t->timestamp('content_edited_at')->nullable()->after('content');
        });

        // Owner decision 2026-12-15: each restaurant keeps what its tap page shows today; the weekly
        // reports are a paid module that only Tuna Azul has.
        $pageModules = ['menu', 'events', 'survey', 'reviews', 'branches', 'wifi'];
        foreach (DB::table('restaurants')->get(['id', 'slug', 'enabled_blocks']) as $r) {
            $blocks = json_decode((string) $r->enabled_blocks, true);
            $modules = array_values(array_intersect(is_array($blocks) && $blocks ? $blocks : $pageModules, $pageModules));
            if ($r->slug === 'tunaazul') {
                $modules[] = 'reports';
            }
            DB::table('restaurants')->where('id', $r->id)->update(['modules' => json_encode($modules)]);
        }
    }

    public function down(): void
    {
        Schema::table('restaurants', function (Blueprint $t) {
            $t->dropColumn(['modules', 'content_edited_at']);
        });
    }
};
