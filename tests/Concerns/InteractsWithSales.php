<?php

namespace Tests\Concerns;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Sales\CashPaymentService;

trait InteractsWithSales
{
    protected function makeProduct(float $price = 75000, array $attrs = []): Product
    {
        $category = $this->makeCategory($attrs['category'] ?? []);

        return Product::create([
            'category_id' => $category->id,
            'name_en' => $attrs['name_en'] ?? 'Test Coffee',
            'name_ar' => $attrs['name_ar'] ?? 'قهوة تجريبية',
            'price' => $price,
            'is_active' => $attrs['is_active'] ?? true,
        ]);
    }

    protected function makePendingOrder(
        User $employee,
        Product $product,
        int $quantity = 1,
        float $discount = 0,
        ?int $customerId = null,
    ): Order {
        $order = Order::create([
            'employee_id' => $employee->id,
            'customer_id' => $customerId,
            'status' => OrderStatus::Pending,
            'subtotal' => 0,
            'discount_amount' => 0,
            'refunded_amount' => 0,
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'category_id' => $product->category_id,
            'product_name_en' => $product->name_en,
            'product_name_ar' => $product->name_ar,
            'category_name_en' => $product->category->name_en,
            'category_name_ar' => $product->category->name_ar,
            'quantity' => $quantity,
            'unit_price' => $product->price,
        ]);
        $order->recalculateTotals($discount);

        return $order;
    }

    protected function makeCompletedOrder(
        User $employee,
        Product $product,
        int $quantity = 1,
        float $discount = 0,
        ?float $cashReceived = null,
        ?User $customer = null,
    ): Order {
        $order = $this->makePendingOrder(
            $employee,
            $product,
            $quantity,
            $discount,
            $customer?->id,
        );
        $cashReceived ??= (float) $order->total_amount;
        app(CashPaymentService::class)->confirm($order, $employee, $cashReceived);

        return $order->fresh(['payments', 'items', 'employee']);
    }
}
