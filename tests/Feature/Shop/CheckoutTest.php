<?php

namespace Tests\Feature\Shop;

use App\Enums\OrderStatus;
use App\Models\Cart;
use App\Models\CouponRedemption;
use App\Models\Order;

class CheckoutTest extends ShopTestCase
{
    public function test_guest_is_sent_to_login_and_returns_to_checkout(): void
    {
        $member = $this->makeUser(['email' => 'g@example.com', 'password' => 'secret-pass-1']);

        $this->get(route('checkout.show'))->assertRedirect(route('login'));

        $this->post(route('login'), ['email' => 'g@example.com', 'password' => 'secret-pass-1'])
            ->assertRedirect(route('checkout.show'));
    }

    public function test_unverified_member_cannot_check_out(): void
    {
        $member = $this->makeUser(['email_verified_at' => null]);

        $this->actingAs($member)->get(route('checkout.show'))->assertRedirect(route('verification.notice'));
        $this->actingAs($member)->post(route('checkout.place'), ['fulfillment_type' => 'pickup'])
            ->assertRedirect(route('verification.notice'));
        $this->assertSame(0, Order::query()->count());
    }

    public function test_staff_cannot_place_online_orders(): void
    {
        $staff = $this->makeUser(['role' => 'staff']);

        $this->actingAs($staff)->get(route('checkout.show'))->assertForbidden();
    }

    public function test_pickup_order_is_created_with_server_side_prices_and_empties_the_cart(): void
    {
        $member = $this->makeUser();
        $product = $this->makeProduct(40000);

        $order = $this->placeOrder($member, $product, 2, ['note' => 'No sugar']);

        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertNull($order->employee_id);
        $this->assertSame('80000.00', $order->subtotal);
        $this->assertSame('80000.00', $order->total_amount);
        $this->assertSame('0.00', $order->delivery_fee);
        $this->assertSame('No sugar', $order->customer_note);
        $this->assertSame(1, $order->statusHistory()->count());
        $this->assertSame(0, Cart::query()->where('user_id', $member->id)->first()->items()->count());
    }

    public function test_price_changed_after_adding_uses_the_current_price(): void
    {
        $member = $this->makeUser();
        $product = $this->makeProduct(40000);
        $this->actingAs($member)->post(route('cart.add'), ['product_id' => $product->id]);

        $product->update(['price' => 50000]);
        $this->actingAs($member)->post(route('checkout.place'), ['fulfillment_type' => 'pickup']);

        $this->assertSame('50000.00', Order::query()->firstOrFail()->total_amount);
    }

    public function test_stock_is_decremented_and_cannot_oversell(): void
    {
        $product = $this->makeProduct(10000);
        $product->update(['stock_quantity' => 3]);
        $alice = $this->makeUser(['email' => 'a@example.com']);
        $bob = $this->makeUser(['email' => 'b@example.com']);

        $this->actingAs($alice)->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 3]);
        $this->actingAs($bob)->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 3]);

        $this->actingAs($alice)->post(route('checkout.place'), ['fulfillment_type' => 'pickup'])->assertSessionHasNoErrors();
        $this->assertSame(0, $product->fresh()->stock_quantity);

        $this->actingAs($bob)->post(route('checkout.place'), ['fulfillment_type' => 'pickup'])->assertSessionHasErrors('cart');
        $this->assertSame(1, Order::query()->count());
        $this->assertSame(0, $product->fresh()->stock_quantity);
    }

    public function test_double_submit_creates_one_order_and_redirects_to_it(): void
    {
        $member = $this->makeUser();
        $product = $this->makeProduct(40000);
        $this->actingAs($member)->post(route('cart.add'), ['product_id' => $product->id]);

        $this->actingAs($member)->post(route('checkout.place'), ['fulfillment_type' => 'pickup']);
        $second = $this->actingAs($member)->post(route('checkout.place'), ['fulfillment_type' => 'pickup']);

        $this->assertSame(1, Order::query()->count());
        $second->assertRedirect(route('member.orders.show', Order::query()->first()->id));
    }

    public function test_empty_cart_cannot_check_out(): void
    {
        $member = $this->makeUser();

        $this->actingAs($member)->get(route('checkout.show'))->assertRedirect(route('cart.show'));
        $this->actingAs($member)->post(route('checkout.place'), ['fulfillment_type' => 'pickup'])
            ->assertSessionHasErrors('cart');
    }

    public function test_delivery_adds_fee_and_snapshots_the_address(): void
    {
        $member = $this->makeUser();
        $address = $this->makeAddress($member, ['street' => 'Original St']);
        $product = $this->makeProduct(30000);

        $order = $this->placeOrder($member, $product, 1, ['fulfillment_type' => 'delivery', 'address_id' => $address->id]);

        $this->assertSame('5000.00', $order->delivery_fee);
        $this->assertSame('35000.00', $order->total_amount);
        $this->assertSame('Original St', $order->delivery_address['street']);

        $address->update(['street' => 'Changed St']);
        $this->assertSame('Original St', $order->fresh()->delivery_address['street']);
    }

    public function test_delivery_is_free_over_the_threshold(): void
    {
        $member = $this->makeUser();
        $address = $this->makeAddress($member);

        $order = $this->placeOrder($member, $this->makeProduct(60000), 2, ['fulfillment_type' => 'delivery', 'address_id' => $address->id]);

        $this->assertSame('0.00', $order->delivery_fee);
        $this->assertSame('120000.00', $order->total_amount);
    }

    public function test_delivery_needs_an_address_the_member_owns(): void
    {
        $member = $this->makeUser(['email' => 'a@example.com']);
        $other = $this->makeUser(['email' => 'b@example.com']);
        $foreign = $this->makeAddress($other);
        $product = $this->makeProduct(30000);
        $this->actingAs($member)->post(route('cart.add'), ['product_id' => $product->id]);

        $this->actingAs($member)->post(route('checkout.place'), ['fulfillment_type' => 'delivery'])
            ->assertSessionHasErrors('address_id');
        $this->actingAs($member)->post(route('checkout.place'), ['fulfillment_type' => 'delivery', 'address_id' => $foreign->id])
            ->assertSessionHasErrors('address_id');
        $this->assertSame(0, Order::query()->count());
    }

    public function test_delivery_minimum_and_switch_are_enforced(): void
    {
        $member = $this->makeUser();
        $address = $this->makeAddress($member);
        $this->actingAs($member)->post(route('cart.add'), ['product_id' => $this->makeProduct(10000)->id]);

        $this->actingAs($member)->post(route('checkout.place'), ['fulfillment_type' => 'delivery', 'address_id' => $address->id])
            ->assertSessionHasErrors('fulfillment_type');

        config(['business.shop.delivery_enabled' => false]);
        $this->actingAs($member)->post(route('checkout.place'), ['fulfillment_type' => 'delivery', 'address_id' => $address->id])
            ->assertSessionHasErrors('fulfillment_type');
        $this->assertSame(0, Order::query()->count());
    }

    public function test_coupon_discounts_the_order_and_is_recorded_once(): void
    {
        $member = $this->makeUser();
        $coupon = $this->makeCoupon(['per_user_limit' => 1]);
        $product = $this->makeProduct(50000);

        $this->actingAs($member)->post(route('cart.add'), ['product_id' => $product->id]);
        $this->actingAs($member)->post(route('cart.coupon.apply'), ['code' => 'SAVE10']);
        $this->actingAs($member)->post(route('checkout.place'), ['fulfillment_type' => 'pickup']);

        $order = Order::query()->firstOrFail();
        $this->assertSame('5000.00', $order->discount_amount);
        $this->assertSame('45000.00', $order->total_amount);
        $this->assertSame('SAVE10', $order->coupon_code);
        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertSame(1, CouponRedemption::query()->count());

        // Second order: the per-customer limit is used up.
        $this->actingAs($member)->post(route('cart.add'), ['product_id' => $product->id]);
        $this->actingAs($member)->post(route('cart.coupon.apply'), ['code' => 'SAVE10'])->assertSessionHasErrors('code');
    }

    public function test_coupon_usage_limit_is_enforced_at_checkout(): void
    {
        $coupon = $this->makeCoupon(['usage_limit' => 1]);
        $alice = $this->makeUser(['email' => 'a@example.com']);
        $bob = $this->makeUser(['email' => 'b@example.com']);
        $product = $this->makeProduct(50000);

        foreach ([$alice, $bob] as $member) {
            $this->actingAs($member)->post(route('cart.add'), ['product_id' => $product->id]);
            $coupon->forceFill([])->save();
        }
        // Both carts hold the coupon (limit not yet reached when applied).
        Cart::query()->update(['coupon_id' => $coupon->id]);

        $this->actingAs($alice)->post(route('checkout.place'), ['fulfillment_type' => 'pickup'])->assertSessionHasNoErrors();
        $this->actingAs($bob)->post(route('checkout.place'), ['fulfillment_type' => 'pickup'])->assertSessionHasErrors('code');

        $this->assertSame(1, Order::query()->count());
        $this->assertSame(1, $coupon->fresh()->used_count);
    }

    public function test_invalid_fulfillment_type_is_rejected(): void
    {
        $member = $this->makeUser();
        $this->actingAs($member)->post(route('cart.add'), ['product_id' => $this->makeProduct()->id]);

        $this->actingAs($member)->post(route('checkout.place'), ['fulfillment_type' => 'teleport'])
            ->assertSessionHasErrors('fulfillment_type');
    }
}
