<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Weekly report weeks per restaurant (owner, 2026-12-29). Empty: Monday to Sunday. A date: weeks
 * run 7 days counted from it, so a Tuesday gives Tuesday-to-Monday weeks (WeeklyReport::weekStart()).
 * Tuna Azul went live on Monday 2026-12-21: its first report covers Dec 21 to 28, the next ones
 * Tuesday to Monday.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurants', function (Blueprint $t) {
            $t->date('report_weeks_from')->nullable()->after('report_email');
        });

        DB::table('restaurants')->where('slug', 'tunaazul')->update(['report_weeks_from' => '2026-12-29']);
    }

    public function down(): void
    {
        Schema::table('restaurants', fn (Blueprint $t) => $t->dropColumn('report_weeks_from'));
    }
};
