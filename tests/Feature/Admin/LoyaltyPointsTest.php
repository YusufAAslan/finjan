<?php

namespace Tests\Feature\Admin;

use App\Models\LoyaltyPointsHistory;
use App\Models\Order;
use App\Sales\PaymentRefundService;
use Tests\AuditTestCase;

class LoyaltyPointsTest extends AuditTestCase
{
    public function test_member_earns_one_point_per_product_on_successful_checkout(): void
    {
        $staff = $this->makeUser(['role' => 'staff']);
        $member = $this->makeUser(['role' => 'member', 'points_balance' => 100]);
        $latte = $this->makeProduct(50000);
        $cake = $this->makeProduct(30000);

        $this->actingAs($staff)->post(route('admin.checkout.store'), [
            'items' => [
                ['product_id' => $latte->id, 'quantity' => 2],
                ['product_id' => $cake->id, 'quantity' => 1],
            ],
            'discount_amount' => 0,
            'cash_received' => 130000,
            'customer_id' => $member->id,
        ])->assertRedirect(route('admin.checkout.index'));

        $order = Order::with('items')->sole();

        $this->assertSame(103, (int) $member->fresh()->points_balance);
        $this->assertDatabaseHas('loyalty_points_history', [
            'user_id' => $member->id,
            'order_id' => $order->id,
            'points' => 3,
            'type' => 'earned',
            'balance_after' => 103,
        ]);
    }

    public function test_walk_in_checkout_does_not_award_points(): void
    {
        $staff = $this->makeUser(['role' => 'staff']);
        $product = $this->makeProduct(50000);

        $this->actingAs($staff)->post(route('admin.checkout.store'), [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 3],
            ],
            'discount_amount' => 0,
            'cash_received' => 150000,
        ])->assertRedirect(route('admin.checkout.index'));

        $this->assertDatabaseCount('loyalty_points_history', 0);
    }

    public function test_full_refund_reverses_awarded_loyalty_points(): void
    {
        $staff = $this->makeUser(['role' => 'staff']);
        $member = $this->makeUser(['role' => 'member', 'points_balance' => 50]);
        $product = $this->makeProduct(40000);
        $order = $this->makeCompletedOrder($staff, $product, quantity: 2, cashReceived: 80000, customer: $member);

        $this->assertSame(52, (int) $member->fresh()->points_balance);

        app(PaymentRefundService::class)->refund($order->payments->first(), 80000);

        $this->assertSame(50, (int) $member->fresh()->points_balance);
        $this->assertDatabaseHas('loyalty_points_history', [
            'user_id' => $member->id,
            'order_id' => $order->id,
            'type' => 'adjusted',
            'points' => -2,
            'balance_after' => 50,
        ]);
    }

    public function test_partial_refund_keeps_loyalty_points(): void
    {
        $staff = $this->makeUser(['role' => 'staff']);
        $member = $this->makeUser(['role' => 'member', 'points_balance' => 0]);
        $product = $this->makeProduct(50000);
        $order = $this->makeCompletedOrder($staff, $product, quantity: 3, cashReceived: 150000, customer: $member);

        $this->assertSame(3, (int) $member->fresh()->points_balance);

        app(PaymentRefundService::class)->refund($order->payments->first(), 50000);

        $this->assertSame(3, (int) $member->fresh()->points_balance);
        $this->assertSame(1, LoyaltyPointsHistory::query()->where('order_id', $order->id)->count());
    }
}
