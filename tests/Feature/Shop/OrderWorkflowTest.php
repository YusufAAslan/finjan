<?php

namespace Tests\Feature\Shop;

use App\Enums\OrderStatus;
use App\Models\LoyaltyPointsHistory;
use App\Models\Order;
use App\Models\PushSubscription;
use App\Models\User;
use Minishlink\WebPush\WebPush;
use Tests\Fixtures\Push\FakeWebPush;

class OrderWorkflowTest extends ShopTestCase
{
    private User $member;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->member = $this->makeUser(['email' => 'm@example.com']);
        $this->staff = $this->makeUser(['role' => 'staff', 'email' => 's@example.com']);
    }

    private function advance(Order $order, string $to)
    {
        return $this->actingAs($this->staff)->post(route('admin.online-orders.advance', $order->id), ['status' => $to]);
    }

    public function test_pickup_order_runs_through_to_completion_and_pays_out_points(): void
    {
        $order = $this->placeOrder($this->member, $this->makeProduct(40000), 2);

        $this->advance($order, 'confirmed')->assertSessionHasNoErrors();
        $this->advance($order, 'preparing')->assertSessionHasNoErrors();
        $this->advance($order, 'ready')->assertSessionHasNoErrors();

        $this->actingAs($this->staff)
            ->post(route('admin.online-orders.complete', $order->id), ['cash_received' => 100000])
            ->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame(OrderStatus::Completed, $order->status);
        $this->assertSame($this->staff->id, $order->employee_id);
        $this->assertSame(1, $order->payments()->count());
        $this->assertTrue(LoyaltyPointsHistory::query()->where('order_id', $order->id)->where('type', 'earned')->exists());
        $this->assertSame(5, $order->statusHistory()->count()); // pending, confirmed, preparing, ready, completed
    }

    public function test_steps_cannot_be_skipped_or_reversed(): void
    {
        $order = $this->placeOrder($this->member, $this->makeProduct());

        $this->advance($order, 'ready')->assertSessionHasErrors('status');
        $this->advance($order, 'completed')->assertSessionHasErrors('status');

        $this->advance($order, 'confirmed');
        $this->advance($order, 'pending')->assertSessionHasErrors('status');
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);
    }

    public function test_cannot_complete_before_it_is_ready(): void
    {
        $order = $this->placeOrder($this->member, $this->makeProduct(40000));

        $this->actingAs($this->staff)
            ->post(route('admin.online-orders.complete', $order->id), ['cash_received' => 40000])
            ->assertSessionHasErrors('status');
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_cash_must_cover_the_total(): void
    {
        $order = $this->placeOrder($this->member, $this->makeProduct(40000));
        foreach (['confirmed', 'preparing', 'ready'] as $step) {
            $this->advance($order, $step);
        }

        $this->actingAs($this->staff)
            ->post(route('admin.online-orders.complete', $order->id), ['cash_received' => 10000])
            ->assertSessionHasErrors();
        $this->assertSame(OrderStatus::Ready, $order->fresh()->status);
        $this->assertSame(0, $order->payments()->count());
    }

    public function test_delivery_order_goes_out_for_delivery_before_completion(): void
    {
        $address = $this->makeAddress($this->member);
        $order = $this->placeOrder($this->member, $this->makeProduct(40000), 1, ['fulfillment_type' => 'delivery', 'address_id' => $address->id]);

        foreach (['confirmed', 'preparing', 'ready'] as $step) {
            $this->advance($order, $step);
        }

        // Ready delivery orders cannot be completed directly.
        $this->actingAs($this->staff)
            ->post(route('admin.online-orders.complete', $order->id), ['cash_received' => 45000])
            ->assertSessionHasErrors('status');

        $this->advance($order, 'out_for_delivery')->assertSessionHasNoErrors();
        $this->actingAs($this->staff)
            ->post(route('admin.online-orders.complete', $order->id), ['cash_received' => 45000])
            ->assertSessionHasNoErrors();

        $this->assertSame(OrderStatus::Completed, $order->fresh()->status);
        $this->assertSame('45000.00', $order->fresh()->total_amount);
    }

    public function test_pickup_order_cannot_be_sent_out_for_delivery(): void
    {
        $order = $this->placeOrder($this->member, $this->makeProduct());
        foreach (['confirmed', 'preparing', 'ready'] as $step) {
            $this->advance($order, $step);
        }

        $this->advance($order, 'out_for_delivery')->assertSessionHasErrors('status');
    }

    public function test_staff_cancel_restocks_releases_coupon_and_records_reason(): void
    {
        $product = $this->makeProduct(50000);
        $product->update(['stock_quantity' => 5]);
        $coupon = $this->makeCoupon();

        $this->actingAs($this->member)->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 2]);
        $this->actingAs($this->member)->post(route('cart.coupon.apply'), ['code' => 'SAVE10']);
        $this->actingAs($this->member)->post(route('checkout.place'), ['fulfillment_type' => 'pickup']);
        $order = Order::query()->firstOrFail();
        $this->assertSame(3, $product->fresh()->stock_quantity);
        $this->assertSame(1, $coupon->fresh()->used_count);

        $this->actingAs($this->staff)
            ->post(route('admin.online-orders.cancel', $order->id), ['reason' => 'Out of milk'])
            ->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame(OrderStatus::Cancelled, $order->status);
        $this->assertSame('Out of milk', $order->cancellation_reason);
        $this->assertNotNull($order->cancelled_at);
        $this->assertSame(5, $product->fresh()->stock_quantity);
        $this->assertSame(0, $coupon->fresh()->used_count);

        // Cancelling twice must not restock twice.
        $this->actingAs($this->staff)->post(route('admin.online-orders.cancel', $order->id))->assertSessionHasErrors('status');
        $this->assertSame(5, $product->fresh()->stock_quantity);
    }

    public function test_member_can_cancel_only_while_pending_and_only_their_own(): void
    {
        $order = $this->placeOrder($this->member, $this->makeProduct());
        $stranger = $this->makeUser(['email' => 'x@example.com']);

        $this->actingAs($stranger)->post(route('member.orders.cancel', $order->id))->assertNotFound();
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);

        $this->advance($order, 'confirmed');
        $this->actingAs($this->member)->post(route('member.orders.cancel', $order->id))->assertSessionHasErrors('status');
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);

        $second = $this->placeOrder($this->member, $this->makeProduct());
        $this->actingAs($this->member)->post(route('member.orders.cancel', $second->id))->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Cancelled, $second->fresh()->status);
    }

    public function test_members_cannot_use_the_staff_endpoints(): void
    {
        $order = $this->placeOrder($this->member, $this->makeProduct());

        $this->actingAs($this->member)->get(route('admin.online-orders.index'))->assertStatus(403);
        $this->actingAs($this->member)
            ->post(route('admin.online-orders.advance', $order->id), ['status' => 'confirmed'])->assertStatus(403);
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_member_sees_own_orders_only(): void
    {
        $order = $this->placeOrder($this->member, $this->makeProduct());
        $stranger = $this->makeUser(['email' => 'x@example.com']);

        $this->actingAs($this->member)->get(route('member.orders.index'))->assertOk()->assertSee($order->number);
        $this->actingAs($this->member)->get(route('member.orders.show', $order->id))->assertOk()->assertSee($order->number);
        $this->actingAs($stranger)->get(route('member.orders.show', $order->id))->assertNotFound();
        $this->actingAs($stranger)->get(route('member.orders.index'))->assertDontSee($order->number);
    }

    public function test_admin_queue_lists_and_filters_online_orders(): void
    {
        $order = $this->placeOrder($this->member, $this->makeProduct());

        $this->actingAs($this->staff)->get(route('admin.online-orders.index'))->assertOk()->assertSee($order->number);
        $this->actingAs($this->staff)->get(route('admin.online-orders.index', ['status' => 'completed']))
            ->assertOk()->assertDontSee($order->number);
        $this->actingAs($this->staff)->get(route('admin.online-orders.show', $order->id))->assertOk()->assertSee($order->number);
    }

    public function test_pos_orders_are_not_reachable_through_the_online_queue(): void
    {
        $pos = $this->makeCompletedOrder($this->staff, $this->makeProduct());

        $this->actingAs($this->staff)->get(route('admin.online-orders.show', $pos->id))->assertNotFound();
        $this->actingAs($this->staff)->post(route('admin.online-orders.cancel', $pos->id))->assertNotFound();
    }

    public function test_status_pushes_reach_the_customer(): void
    {
        config(['services.webpush.vapid' => [
            'subject' => 'https://finjan.test', 'public_key' => 'pub', 'private_key' => 'priv',
        ]]);
        $webPush = new FakeWebPush;
        $this->app->instance(WebPush::class, $webPush);

        $subscription = new PushSubscription([
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/device-1',
            'public_key' => 'p256dh-key',
            'auth_token' => 'auth-secret',
            'locale' => 'en',
        ]);
        $subscription->user_id = $this->member->id;
        $subscription->save();

        $order = $this->placeOrder($this->member, $this->makeProduct());
        $this->advance($order, 'confirmed');

        $this->assertCount(1, $webPush->sent);
        $payload = json_decode($webPush->sent[0]['payload'], true);
        $this->assertStringContainsString($order->number, $payload['title']);
        $this->assertSame('/member/orders/'.$order->id, $payload['url']);

        // Preparing is not a notifying step.
        $this->advance($order, 'preparing');
        $this->assertCount(1, $webPush->sent);
    }
}
