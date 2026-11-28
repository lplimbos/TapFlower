<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Weekly reports: the numbers for one restaurant and one week (Monday to Sunday in the
 * restaurant's time zone), the optional Claude-written summary, and when it was emailed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->date('period_start');                 // Monday, restaurant time zone
            $t->date('period_end');                   // Sunday (inclusive)
            $t->json('data');                         // everything WeeklyReport::build() returns
            $t->text('summary')->nullable();          // Claude-written summary (Spanish)
            $t->string('summary_model', 64)->nullable();
            $t->text('summary_error')->nullable();
            $t->timestamp('generated_at');
            $t->string('recipients')->nullable();     // comma-separated, as sent
            $t->timestamp('emailed_at')->nullable();
            $t->text('email_error')->nullable();
            $t->timestamps();
            $t->unique(['restaurant_id', 'period_start']);
        });

        Schema::table('restaurants', function (Blueprint $t) {
            // Who gets the weekly report (comma-separated). Empty: the alert email.
            $t->string('report_email')->nullable()->after('alert_email');
        });
    }

    public function down(): void
    {
        Schema::table('restaurants', fn (Blueprint $t) => $t->dropColumn('report_email'));
        Schema::dropIfExists('reports');
    }
};
