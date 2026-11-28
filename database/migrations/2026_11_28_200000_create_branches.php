<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A restaurant has many branches. Review links and "Cómo llegar" belong to a branch, waiters
 * belong to a branch, and events / survey answers record the branch at the time they happen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurants', function (Blueprint $t) {
            $t->json('texts')->nullable()->after('links'); // restaurant-specific wording, {"key": {"es": ..., "en": ...}}
        });

        Schema::create('branches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->string('slug', 64);
            $t->string('name');
            $t->boolean('is_default')->default(false); // opened by /{slug} and by cards with no branch
            $t->json('address')->nullable();           // {"es": "...", "en": "..."}
            $t->string('phone', 32)->nullable();
            $t->json('links')->nullable();             // {"reviews": {"google": url, ...}, "directions": url}
            $t->unsignedSmallInteger('position')->default(0);
            $t->boolean('active')->default(true);
            $t->timestamps();
            $t->unique(['restaurant_id', 'slug']);
        });

        Schema::table('waiters', function (Blueprint $t) {
            $t->foreignId('branch_id')->nullable()->after('restaurant_id')->constrained()->nullOnDelete();
        });
        Schema::table('cards', function (Blueprint $t) {
            $t->foreignId('branch_id')->nullable()->after('restaurant_id')->constrained()->nullOnDelete();
        });
        Schema::table('card_assignments', function (Blueprint $t) {
            $t->foreignId('branch_id')->nullable()->after('restaurant_id')->constrained()->nullOnDelete();
        });
        Schema::table('events', function (Blueprint $t) {
            $t->foreignId('branch_id')->nullable()->after('restaurant_id')->constrained()->nullOnDelete();
            $t->index(['branch_id', 'occurred_at']);
        });
        Schema::table('survey_answers', function (Blueprint $t) {
            $t->foreignId('branch_id')->nullable()->after('restaurant_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        foreach (['survey_answers', 'events', 'card_assignments', 'cards', 'waiters'] as $table) {
            Schema::table($table, function (Blueprint $t) use ($table) {
                if ($table === 'events') {
                    $t->dropIndex(['branch_id', 'occurred_at']);
                }
                $t->dropConstrainedForeignId('branch_id');
            });
        }
        Schema::dropIfExists('branches');
        Schema::table('restaurants', fn (Blueprint $t) => $t->dropColumn('texts'));
    }
};
