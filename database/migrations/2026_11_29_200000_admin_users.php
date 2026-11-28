<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admin accounts (P2-C). The super-admin signs in with the TAPFLOWER_ADMIN_KEY link; everyone
 * else with a personal sign-in link (only its hash is stored). Restaurant access goes through
 * restaurant_user with a role per restaurant (owner|manager).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('password')->nullable()->change();
            $t->boolean('is_admin')->default(false)->after('password');
            $t->boolean('active')->default(true)->after('is_admin');
            $t->char('login_token_hash', 64)->nullable()->unique()->after('active');
            $t->timestamp('login_token_at')->nullable()->after('login_token_hash');
            $t->timestamp('last_login_at')->nullable()->after('login_token_at');
        });

        Schema::create('restaurant_user', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('role', 16);   // owner | manager
            $t->timestamps();
            $t->unique(['restaurant_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_user');
        Schema::table('users', function (Blueprint $t) {
            $t->dropUnique(['login_token_hash']);
            $t->dropColumn(['is_admin', 'active', 'login_token_hash', 'login_token_at', 'last_login_at']);
        });
    }
};
