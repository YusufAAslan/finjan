<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bot_intents', function (Blueprint $table) {
            $table->id();
            $table->string('key', 50)->unique();
            $table->string('description')->nullable();
            $table->string('tool', 50)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedTinyInteger('priority')->default(5);
            $table->timestamps();
        });

        Schema::create('bot_keywords', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intent_id')->constrained('bot_intents')->cascadeOnDelete();
            $table->string('phrase', 150);
            // Unique: a phrase belongs to exactly one intent.
            $table->string('phrase_normalized', 150)->unique();
            $table->string('language', 10);
            $table->decimal('weight', 3, 2)->default(1);
            $table->string('match_type', 10)->default('word');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['intent_id', 'is_active']);
        });

        Schema::create('product_aliases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('alias', 100);
            $table->string('alias_normalized', 100)->index();
            $table->string('language', 10);
            $table->timestamps();

            $table->unique(['product_id', 'alias_normalized']);
        });

        Schema::create('category_aliases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('alias', 100);
            $table->string('alias_normalized', 100)->index();
            $table->string('language', 10);
            $table->timestamps();

            $table->unique(['category_id', 'alias_normalized']);
        });

        Schema::create('bot_stopwords', function (Blueprint $table) {
            $table->id();
            $table->string('word', 50);
            $table->string('word_normalized', 50)->unique();
            $table->string('language', 10);
            $table->timestamps();
        });

        Schema::create('bot_unmatched_logs', function (Blueprint $table) {
            $table->id();
            $table->string('text_normalized', 500);
            $table->string('sender_hash', 64)->index();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bot_unmatched_logs');
        Schema::dropIfExists('bot_stopwords');
        Schema::dropIfExists('category_aliases');
        Schema::dropIfExists('product_aliases');
        Schema::dropIfExists('bot_keywords');
        Schema::dropIfExists('bot_intents');
    }
};
