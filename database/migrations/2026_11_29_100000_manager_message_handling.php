<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Inbox for "Avisar al gerente": mark a message as handled, with a short internal note. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('manager_messages', function (Blueprint $t) {
            $t->timestamp('handled_at')->nullable()->after('alerted_at');
            $t->string('handled_note', 500)->nullable()->after('handled_at');
        });
    }

    public function down(): void
    {
        Schema::table('manager_messages', fn (Blueprint $t) => $t->dropColumn(['handled_at', 'handled_note']));
    }
};
