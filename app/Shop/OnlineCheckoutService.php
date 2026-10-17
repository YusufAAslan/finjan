<?php

namespace App\Shop;

use App\Enums\FulfillmentType;
use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Models\Address;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Turns a member's cart into a pending online order.
 *
 * Everything is re-read from the database inside one transaction with row locks on the cart,
 * the products and the coupon: prices, stock and coupon limits are never taken from the browser,
 * two simultaneous orders cannot oversell the last units, and a double-clicked "Place order"
 * finds an empty cart the second time instead of creating a duplicate order.
 */
final class OnlineCheckoutService
{
    public function __construct(
        private readonly CartPricer $pricer,
        private readonly CouponService $coupons,
    ) {}

    public function place(
        User $member,
        FulfillmentType $fulfillment,
        ?int $addressId = null,
        ?string $note = null,
    ): Order {
        if (! $member->is_active || ! $member->isMember()) {
            throw ValidationException::withMessages(['cart' => __('shop.checkout.members_only')]);
        }

        return DB::transaction(function () use ($member, $fulfillment, $addressId, $note): Order {
            $cart = Cart::query()->where('user_id', $member->id)->lockForUpdate()->first();
            $items = $cart ? $cart->items()->orderBy('id')->get() : collect();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['cart' => __('shop.checkout.empty_cart')]);
            }

            // Lock products in id order so concurrent checkouts cannot deadlock.
            $products = Product::query()
                ->with('category')
                ->whereIn('id', $items->pluck('product_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $problems = [];
            $subtotal = 0.0;
            foreach ($items as $item) {
                $product = $products->get($item->product_id);

                if ($product === null || ! $product->is_active) {
                    $problems[] = __('shop.cart.unavailable_named', ['name' => $product?->name ?? '#'.$item->product_id]);

                    continue;
                }
                if ($product->is_sold_out) {
                    $problems[] = __('shop.cart.sold_out', ['name' => $product->name]);

                    continue;
                }
                if ($item->quantity > $product->maxOrderable()) {
                    $problems[] = __('shop.cart.only_left', ['name' => $product->name, 'count' => $product->maxOrderable()]);

                    continue;
                }

                $subtotal += $item->quantity * (float) $product->price;
            }

            if ($problems !== []) {
                throw ValidationException::withMessages(['cart' => $problems]);
            }
            $subtotal = round($subtotal, 2);

            $coupon = null;
            $discount = 0.0;
            if ($cart->coupon_id !== null) {
                $coupon = Coupon::query()->lockForUpdate()->find($cart->coupon_id);
                $problem = $coupon === null
                    ? __('shop.coupon.invalid')
                    : $this->coupons->problem($coupon, $member, $subtotal);

                if ($problem !== null) {
                    throw ValidationException::withMessages(['code' => $problem]);
                }
                $discount = $this->coupons->discount($coupon, $subtotal);
            }

            $afterDiscount = round($subtotal - $discount, 2);
            $address = null;
            $fee = 0.0;

            if ($fulfillment === FulfillmentType::Delivery) {
                if (! config('business.shop.delivery_enabled')) {
                    throw ValidationException::withMessages(['fulfillment_type' => __('shop.checkout.delivery_disabled')]);
                }

                // Ownership is part of the query: another member's address id finds nothing.
                $address = $addressId
                    ? Address::query()->where('user_id', $member->id)->find($addressId)
                    : null;
                if ($address === null) {
                    throw ValidationException::withMessages(['address_id' => __('shop.checkout.address_required')]);
                }

                $minimum = (float) config('business.shop.delivery_min_order');
                if ($minimum > 0 && $afterDiscount < $minimum) {
                    throw ValidationException::withMessages([
                        'fulfillment_type' => __('shop.checkout.delivery_minimum', ['amount' => number_format($minimum)]),
                    ]);
                }

                [$fee] = $this->pricer->deliveryFee($fulfillment, $afterDiscount);
            }

            $order = Order::create([
                'employee_id' => null,
                'customer_id' => $member->id,
                'channel' => OrderChannel::Online,
                'fulfillment_type' => $fulfillment,
                'status' => OrderStatus::Pending,
                'subtotal' => 0,
                'discount_amount' => 0,
                'delivery_fee' => 0,
                'refunded_amount' => 0,
                'delivery_address' => $address?->snapshot(),
                'coupon_id' => $coupon?->id,
                'coupon_code' => $coupon?->code,
                'customer_note' => $note !== null && trim($note) !== '' ? trim($note) : null,
                'placed_at' => now(),
            ]);

            foreach ($items as $item) {
                $product = $products->get($item->product_id);

                $order->items()->create([
                    'product_id' => $product->id,
                    'category_id' => $product->category_id,
                    'product_name_en' => $product->name_en,
                    'product_name_ar' => $product->name_ar,
                    'category_name_en' => $product->category?->name_en,
                    'category_name_ar' => $product->category?->name_ar,
                    'quantity' => $item->quantity,
                    'unit_price' => $product->price,
                ]);

                if ($product->tracksStock()) {
                    $product->decrement('stock_quantity', $item->quantity);
                }
            }

            $order->recalculateTotals($discount, $fee);

            if ($coupon !== null) {
                CouponRedemption::create([
                    'coupon_id' => $coupon->id,
                    'user_id' => $member->id,
                    'order_id' => $order->id,
                    'amount' => $discount,
                ]);
                $coupon->increment('used_count');
            }

            $order->statusHistory()->create([
                'from_status' => null,
                'to_status' => OrderStatus::Pending,
                'user_id' => $member->id,
            ]);

            $cart->items()->delete();
            $cart->forceFill(['coupon_id' => null])->save();

            return $order->fresh(['items', 'statusHistory']);
        }, 3);
    }
}
