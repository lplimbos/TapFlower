<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cards', function (Blueprint $t) {
            $t->string('batch', 64)->nullable()->after('code');   // print run, e.g. tunaazul-1
            $t->timestamp('checked_at')->nullable()->after('waiter_id'); // chip + QR confirmed on the check page
            $t->index('batch');
        });
    }

    public function down(): void
    {
        Schema::table('cards', function (Blueprint $t) {
            $t->dropIndex(['batch']);
            $t->dropColumn(['batch', 'checked_at']);
        });
    }
};
