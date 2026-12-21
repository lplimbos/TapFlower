<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Anonymous phone identifier (owner decision 2026-12-21). The tap page keeps a random id in the
 * phone's browser storage (no cookie, no name) and sends it with the visit and its clicks; only a
 * salted hash of it is stored here. Used to spot one phone clicking the review buttons on one
 * waiter's cards again and again (waiters scanning their own cards), which IP + browser alone
 * can't tell apart on the restaurant's Wi-Fi or across mobile-data addresses.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $t) {
            $t->char('device_hash', 64)->nullable()->after('visitor_hash');
            $t->index(['restaurant_id', 'device_hash']);
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $t) {
            $t->dropIndex(['restaurant_id', 'device_hash']);
            $t->dropColumn('device_hash');
        });
    }
};
