<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Secure sign-in (2026-12-12): email + password, plus a code by email on devices that aren't
 * trusted yet. The old personal links become one-time "create your password" links:
 *  - login_token_expires_at: when the current invitation / reset link stops working
 *    (existing links keep their old 90-day end, so a link already handed out still works once);
 *  - auth_epoch: bumped on password change, "close all sessions", deactivation and new links;
 *    sessions and trusted devices made under an older epoch stop working;
 *  - password_set_at: shown in Usuarios.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->timestamp('login_token_expires_at')->nullable()->after('login_token_at');
            $t->unsignedInteger('auth_epoch')->default(0)->after('login_token_expires_at');
            $t->timestamp('password_set_at')->nullable()->after('auth_epoch');
        });

        foreach (DB::table('users')->whereNotNull('login_token_hash')->get(['id', 'login_token_at']) as $u) {
            $from = $u->login_token_at ? \Illuminate\Support\Carbon::parse($u->login_token_at) : now();
            DB::table('users')->where('id', $u->id)->update(['login_token_expires_at' => $from->addDays(90)]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['login_token_expires_at', 'auth_epoch', 'password_set_at']);
        });
    }
};
