<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loyalty_points_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->onDelete('cascade');
            // Positive = earned, negative = redeemed
            $table->integer('points');
            $table->enum('type', ['earned', 'redeemed', 'adjusted', 'expired'])->index();
            $table->string('description')->nullable();
            // Balance snapshot after this transaction for easy display
            $table->unsignedInteger('balance_after')->default(0);
            $table->foreignId('created_by')
                  ->nullable()
                  ->constrained('users')
                  ->onDelete('set null');
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loyalty_points_history');
    }
};
