<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('title_ar', 80);
            $table->string('title_en', 80);
            $table->string('body_ar', 240);
            $table->string('body_en', 240);
            $table->string('url', 255)->nullable();
            // draft → queued (confirmed, fan-out pending) → sent | failed
            $table->string('status', 16)->default('draft')->index();
            $table->unsignedInteger('recipients_count')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_campaigns');
    }
};
