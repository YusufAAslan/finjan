<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cup_readings', function (Blueprint $table) {
            $table->id();
            // Kept when the member is deleted: the credits were still spent.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->uuid('idempotency_key');
            $table->string('status', 20);
            $table->decimal('credits', 10, 5); // reserved first, then the real cost
            $table->string('title_ar', 120)->nullable();
            $table->string('title_en', 120)->nullable();
            $table->text('reading_ar')->nullable();
            $table->text('reading_en')->nullable();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'idempotency_key']);
            $table->index(['user_id', 'updated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cup_readings');
    }
};
