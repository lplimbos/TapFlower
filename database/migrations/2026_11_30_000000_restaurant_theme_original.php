<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // The design as Marketing Sunflower made it, so owners' changes in Admin → Diseño can be undone.
    public function up(): void
    {
        Schema::table('restaurants', function (Blueprint $t) {
            $t->json('branding_original')->nullable()->after('branding');
        });
        DB::table('restaurants')->whereNull('branding_original')->update(['branding_original' => DB::raw('branding')]);
    }

    public function down(): void
    {
        Schema::table('restaurants', function (Blueprint $t) {
            $t->dropColumn('branding_original');
        });
    }
};
