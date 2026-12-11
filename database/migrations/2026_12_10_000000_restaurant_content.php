<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Page content shown on the tap page itself: inline menu and event series (see App\Support\RestaurantContent).
    public function up(): void
    {
        Schema::table('restaurants', function (Blueprint $t) {
            $t->json('content')->nullable()->after('links');
        });
    }

    public function down(): void
    {
        Schema::table('restaurants', function (Blueprint $t) {
            $t->dropColumn('content');
        });
    }
};
