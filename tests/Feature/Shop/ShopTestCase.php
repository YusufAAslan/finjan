<?php

namespace Tests\Feature\Shop;

use App\Models\Address;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Tests\AuditTestCase;

abstract class ShopTestCase extends AuditTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['business.shop' => array_merge(config('business.shop'), [
            'delivery_enabled' => true,
            'delivery_fee' => 5000,
            'free_delivery_over' => 100000,
            'delivery_min_order' => 20000,
        ])]);
    }

    protected function makeAddress(User $user, array $attrs = []): Address
    {
        $address = new Address(array_merge([
            'label' => 'Home',
            'recipient_name' => $user->name,
            'phone' => '+963912345678',
            'city' => 'Damascus',
            'street' => 'Baghdad St',
        ], $attrs));
        $address->user_id = $user->id;
        $address->is_default = $attrs['is_default'] ?? false;
        $address->save();

        return $address;
    }

    protected function makeCoupon(array $attrs = []): Coupon
    {
        return Coupon::create(array_merge([
            'code' => 'SAVE10',
            'type' => 'percent',
            'value' => 10,
            'min_subtotal' => 0,
            'is_active' => true,
        ], $attrs));
    }

    /** Put $qty of $product into $member's cart over HTTP and return the placed order. */
    protected function placeOrder(User $member, Product $product, int $qty = 1, array $checkout = []): Order
    {
        $this->actingAs($member)->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => $qty])
            ->assertSessionHasNoErrors();

        $this->actingAs($member)->post(route('checkout.place'), array_merge(['fulfillment_type' => 'pickup'], $checkout))
            ->assertSessionHasNoErrors();

        return Order::query()->online()->where('customer_id', $member->id)->latest('id')->firstOrFail();
    }
}
