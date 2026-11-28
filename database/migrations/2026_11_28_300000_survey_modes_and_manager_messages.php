<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurants', function (Blueprint $t) {
            // {"mode": "off|percent|rotate|full", "percent": 0-100, "comment": bool}
            $t->json('survey_settings')->nullable()->after('survey_display_mode');
            $t->unsignedInteger('survey_rotation')->default(0)->after('survey_settings'); // round-robin counter
        });

        Schema::table('survey_questions', function (Blueprint $t) {
            // main: the question(s) asked first (rotated in "rotate" mode);
            // followup: optional short step after; comment: the optional free-text box.
            $t->string('group', 16)->default('main')->after('type');
        });

        Schema::table('survey_answers', function (Blueprint $t) {
            $t->text('value_other')->nullable()->after('value_text'); // "Otro" free text
            $t->unique(['session_token', 'question_id']);              // one answer per question per visit
        });

        // "Tell the manager directly": the only place a diner may leave personal data, by choice.
        Schema::create('manager_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('card_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('waiter_id')->nullable()->constrained()->nullOnDelete();
            $t->string('session_token', 64)->nullable();
            $t->text('message');
            $t->string('contact_name', 120)->nullable();
            $t->string('contact_phone', 40)->nullable();
            $t->string('contact_email', 190)->nullable();
            $t->string('locale', 5)->nullable();
            $t->char('ip_hash', 64)->nullable();
            $t->timestamp('alerted_at')->nullable(); // set when the alert email goes out (WP5)
            $t->timestamps();
            $t->index(['restaurant_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manager_messages');
        Schema::table('survey_answers', function (Blueprint $t) {
            $t->dropUnique(['session_token', 'question_id']);
            $t->dropColumn('value_other');
        });
        Schema::table('survey_questions', fn (Blueprint $t) => $t->dropColumn('group'));
        Schema::table('restaurants', fn (Blueprint $t) => $t->dropColumn(['survey_settings', 'survey_rotation']));
    }
};
