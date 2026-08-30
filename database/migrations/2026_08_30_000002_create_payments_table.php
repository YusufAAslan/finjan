<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('method', 30);
            $table->string('status', 30)->default('pending');
            $table->decimal('amount', 14, 2);
            $table->decimal('refunded_amount', 14, 2)->default(0);
            $table->timestamp('paid_at')->nullable();
            $table->string('provider', 100)->nullable();
            $table->string('transaction_id', 191)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['provider', 'transaction_id']);
            $table->index(['order_id', 'status']);
            $table->index(['method', 'status', 'paid_at']);
        });

        DB::table('orders')
            ->whereNotNull('payment_method')
            ->whereIn('status', ['completed', 'refunded'])
            ->orderBy('id')
            ->each(function (object $order): void {
                DB::table('payments')->insert([
                    'order_id' => $order->id,
                    'method' => $order->payment_method,
                    'status' => $order->refunded_amount >= $order->total_amount ? 'refunded' : 'paid',
                    'amount' => $order->total_amount,
                    'refunded_amount' => $order->refunded_amount,
                    'paid_at' => $order->completed_at ?? $order->created_at,
                    'metadata' => json_encode(['migrated_from_orders' => true]),
                    'created_at' => $order->created_at,
                    'updated_at' => now(),
                ]);
            });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['payment_method', 'status', 'completed_at']);
            $table->dropColumn('payment_method');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_method', 20)->nullable()->after('status');
            $table->index(['payment_method', 'status', 'completed_at']);
        });

        DB::table('payments')
            ->whereIn('status', ['paid', 'refunded'])
            ->orderBy('id')
            ->each(function (object $payment): void {
                DB::table('orders')
                    ->where('id', $payment->order_id)
                    ->whereNull('payment_method')
                    ->update(['payment_method' => $payment->method]);
            });

        Schema::dropIfExists('payments');
    }
};
