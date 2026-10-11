<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Online orders exist before any staff member touches them.
            $table->foreignId('employee_id')->nullable()->change();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('channel', 10)->default('pos')->after('customer_id');
            $table->string('fulfillment_type', 10)->nullable()->after('channel');
            $table->decimal('delivery_fee', 14, 2)->default(0)->after('discount_amount');
            $table->json('delivery_address')->nullable()->after('fulfillment_type');
            $table->foreignId('coupon_id')->nullable()->after('delivery_address')
                ->constrained()->nullOnDelete();
            $table->string('coupon_code', 40)->nullable()->after('coupon_id');
            $table->text('customer_note')->nullable()->after('coupon_code');
            $table->timestamp('placed_at')->nullable()->after('completed_at');
            $table->timestamp('cancelled_at')->nullable()->after('placed_at');
            $table->string('cancellation_reason', 255)->nullable()->after('cancelled_at');

            $table->index(['channel', 'status', 'created_at']);
            $table->index(['customer_id', 'created_at']);
        });

        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('note', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['order_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_histories');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['channel', 'status', 'created_at']);
            $table->dropIndex(['customer_id', 'created_at']);
            $table->dropConstrainedForeignId('coupon_id');
            $table->dropColumn([
                'channel', 'fulfillment_type', 'delivery_fee', 'delivery_address',
                'coupon_code', 'customer_note', 'placed_at', 'cancelled_at', 'cancellation_reason',
            ]);
        });

        // employee_id is intentionally left nullable on rollback: restoring NOT NULL would fail
        // as soon as one online order exists.
    }
};
