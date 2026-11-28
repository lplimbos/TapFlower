<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restaurants', function (Blueprint $t) {
            $t->id();
            $t->string('slug', 64)->unique();
            $t->string('name');
            $t->json('branding')->nullable();        // logo, colors
            $t->json('enabled_blocks')->nullable();  // ordered list of diner-page blocks
            $t->json('links')->nullable();           // review / social / menu / wifi
            $t->string('default_locale', 5)->default('es');
            $t->json('locales')->nullable();         // supported locales
            $t->string('timezone', 64)->default('America/Mexico_City');
            $t->string('survey_display_mode', 16)->default('stepped'); // stepped|single
            $t->string('alert_email')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('waiters', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('cards', function (Blueprint $t) {
            $t->id();
            $t->char('code', 6)->unique();
            $t->string('status', 16)->default('unassigned'); // active|disabled|unassigned
            $t->foreignId('restaurant_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('waiter_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
            $t->index('status');
        });

        // Who held a card and when, so taps are credited to the holder at tap time.
        Schema::create('card_assignments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('card_id')->constrained()->cascadeOnDelete();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('waiter_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('starts_at');
            $t->timestamp('ends_at')->nullable();
            $t->timestamps();
            $t->index(['card_id', 'starts_at', 'ends_at']);
        });

        Schema::create('survey_templates', function (Blueprint $t) {
            $t->id();
            $t->string('key', 64)->unique();
            $t->string('name');
            $t->timestamps();
        });

        // template_id set => default template question; restaurant_id set => restaurant's own copy.
        Schema::create('survey_questions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('template_id')->nullable()->constrained('survey_templates')->cascadeOnDelete();
            $t->foreignId('restaurant_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('key', 64);
            $t->string('type', 16);                  // rating|text|choice
            $t->json('prompt');                      // {"es": "...", "en": "..."}
            $t->json('options')->nullable();
            $t->unsignedSmallInteger('position')->default(0);
            $t->boolean('active')->default(true);
            $t->timestamps();
            $t->index(['restaurant_id', 'position']);
        });

        Schema::create('events', function (Blueprint $t) {
            $t->id();
            $t->string('type', 24);                  // tap|scan|click|open|survey_answer
            $t->string('source', 8)->nullable();     // nfc|qr
            $t->foreignId('card_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('waiter_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->string('target', 64)->nullable();    // block/link clicked
            $t->string('locale', 5)->nullable();
            $t->char('ip_hash', 64)->nullable();     // salted SHA-256; never the raw IP
            $t->json('meta')->nullable();
            $t->timestamp('occurred_at')->useCurrent();
            $t->index(['restaurant_id', 'type', 'occurred_at']);
            $t->index(['waiter_id', 'occurred_at']);
            $t->index(['card_id', 'occurred_at']);
        });

        Schema::create('survey_answers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('event_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('question_id')->constrained('survey_questions')->cascadeOnDelete();
            $t->foreignId('card_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('waiter_id')->nullable()->constrained()->nullOnDelete();
            $t->string('session_token', 64)->nullable(); // groups answers of one diner visit
            $t->unsignedSmallInteger('value_int')->nullable();
            $t->text('value_text')->nullable();
            $t->string('locale', 5)->nullable();
            $t->timestamp('answered_at')->useCurrent();
            $t->index(['restaurant_id', 'answered_at']);
        });

        Schema::create('alerts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 24);                  // low_score|complaint
            $t->string('session_token', 64)->nullable();
            $t->string('recipient');
            $t->string('subject');
            $t->string('status', 16)->default('pending'); // pending|sent|failed
            $t->text('error')->nullable();
            $t->timestamp('sent_at')->nullable();
            $t->timestamps();
            $t->index(['restaurant_id', 'status']);
        });
    }

    public function down(): void
    {
        foreach (['alerts', 'survey_answers', 'events', 'survey_questions', 'survey_templates', 'card_assignments', 'cards', 'waiters', 'restaurants'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
