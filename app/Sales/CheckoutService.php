<?php

namespace App\Sales;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CheckoutService
{
    public function __construct(private readonly CashPaymentService $cashPayments) {}

    /**
     * @param  array<int, array{product_id: int, quantity: int}>  $items
     */
    public function checkout(
        User $cashier,
        array $items,
        float $discountAmount,
        float $cashReceived,
        ?int $customerId = null,
        ?CarbonInterface $paidAt = null,
    ): Order {
        return DB::transaction(function () use (
            $cashier,
            $items,
            $discountAmount,
            $cashReceived,
            $customerId,
            $paidAt,
        ): Order {
            if (collect($items)->pluck('product_id')->duplicates()->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'items' => __('checkout.validation.duplicate_product'),
                ]);
            }

            $products = Product::query()
                ->with('category')
                ->active()
                ->whereIn('id', collect($items)->pluck('product_id'))
                ->get()
                ->keyBy('id');

            if ($products->count() !== count($items)) {
                throw ValidationException::withMessages([
                    'items' => __('checkout.validation.product_unavailable'),
                ]);
            }

            $order = Order::create([
                'employee_id' => $cashier->id,
                'customer_id' => $customerId,
                'status' => OrderStatus::Pending,
                'subtotal' => 0,
                'discount_amount' => 0,
                'refunded_amount' => 0,
            ]);

            foreach ($items as $item) {
                $product = $products->get($item['product_id']);
                $order->items()->create([
                    'product_id' => $product->id,
                    'category_id' => $product->category_id,
                    'product_name_en' => $product->name_en,
                    'product_name_ar' => $product->name_ar,
                    'category_name_en' => $product->category?->name_en,
                    'category_name_ar' => $product->category?->name_ar,
                    'quantity' => $item['quantity'],
                    'unit_price' => $product->price,
                ]);
            }

            $subtotal = (float) $order->items()->sum('line_total');
            if ($discountAmount >= $subtotal) {
                throw ValidationException::withMessages([
                    'discount_amount' => __('checkout.validation.discount_exceeds_subtotal'),
                ]);
            }

            $order->recalculateTotals($discountAmount);
            $this->cashPayments->confirm($order, $cashier, $cashReceived, $paidAt);

            return $order->fresh(['items', 'payments']);
        }, 3);
    }
}
