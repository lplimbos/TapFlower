<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $t) {
            $t->string('session_token', 64)->nullable()->after('locale'); // the page visit (ties clicks to the tap)
            $t->char('visitor_hash', 64)->nullable()->after('ip_hash');  // salted hash of IP + browser, for duplicate collapse
            $t->index('session_token');
            $t->index(['visitor_hash', 'occurred_at']);
        });

        Schema::table('alerts', function (Blueprint $t) {
            $t->unsignedTinyInteger('attempts')->default(0)->after('status'); // status: pending|sent|failed|cancelled
        });
    }

    public function down(): void
    {
        Schema::table('alerts', fn (Blueprint $t) => $t->dropColumn('attempts'));
        Schema::table('events', function (Blueprint $t) {
            $t->dropIndex(['visitor_hash', 'occurred_at']);
            $t->dropIndex(['session_token']);
            $t->dropColumn(['session_token', 'visitor_hash']);
        });
    }
};
