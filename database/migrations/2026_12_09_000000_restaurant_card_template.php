<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Printed card design set in Admin → Imprimir tarjetas (see App\Support\CardTemplate).
    public function up(): void
    {
        Schema::table('restaurants', function (Blueprint $t) {
            $t->json('card_template')->nullable()->after('branding_original');
        });
    }

    public function down(): void
    {
        Schema::table('restaurants', function (Blueprint $t) {
            $t->dropColumn('card_template');
        });
    }
};
