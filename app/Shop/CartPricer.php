<?php

namespace App\Shop;

use App\Enums\FulfillmentType;
use App\Models\Cart;
use App\Models\User;

/** Prices a cart from live product data. Used for display and, again, at checkout. */
final class CartPricer
{
    public function __construct(private readonly CouponService $coupons) {}

    public function summarize(
        ?Cart $cart,
        ?User $user = null,
        FulfillmentType $fulfillment = FulfillmentType::Pickup,
    ): CartSummary {
        $items = $cart
            ? $cart->items()->with('product.category')->orderBy('id')->get()
            : collect();

        $lines = $items
            ->filter(fn ($item) => $item->product !== null)
            ->map(fn ($item) => new CartLine(
                product: $item->product,
                quantity: $item->quantity,
                unitPrice: (float) $item->product->price,
                note: $item->note,
                issue: $this->issueFor($item->product, $item->quantity),
            ))
            ->values();

        $subtotal = round((float) $lines->sum(fn (CartLine $line) => $line->total()), 2);

        $coupon = $cart?->coupon;
        $problem = null;
        $discount = 0.0;
        if ($coupon !== null) {
            $problem = $this->coupons->problem($coupon, $user, $subtotal);
            if ($problem === null) {
                $discount = $this->coupons->discount($coupon, $subtotal);
            }
        }

        [$fee, $free] = $this->deliveryFee($fulfillment, round($subtotal - $discount, 2));

        return new CartSummary(
            lines: $lines,
            subtotal: $subtotal,
            discount: $discount,
            deliveryFee: $fee,
            total: round($subtotal - $discount + $fee, 2),
            fulfillment: $fulfillment,
            coupon: $coupon,
            couponProblem: $problem,
            freeDelivery: $free,
        );
    }

    /** The same priced cart for another fulfillment type, without reloading anything. */
    public function withFulfillment(CartSummary $summary, FulfillmentType $type): CartSummary
    {
        [$fee, $free] = $this->deliveryFee($type, round($summary->subtotal - $summary->discount, 2));

        return new CartSummary(
            lines: $summary->lines,
            subtotal: $summary->subtotal,
            discount: $summary->discount,
            deliveryFee: $fee,
            total: round($summary->subtotal - $summary->discount + $fee, 2),
            fulfillment: $type,
            coupon: $summary->coupon,
            couponProblem: $summary->couponProblem,
            freeDelivery: $free,
        );
    }

    /** @return array{0: float, 1: bool} fee and whether it was waived */
    public function deliveryFee(FulfillmentType $type, float $subtotalAfterDiscount): array
    {
        if ($type !== FulfillmentType::Delivery) {
            return [0.0, false];
        }

        $threshold = (float) config('business.shop.free_delivery_over');
        if ($threshold > 0 && $subtotalAfterDiscount >= $threshold) {
            return [0.0, true];
        }

        return [round((float) config('business.shop.delivery_fee'), 2), false];
    }

    private function issueFor($product, int $quantity): ?string
    {
        if (! $product->is_active) {
            return __('shop.cart.unavailable_named', ['name' => $product->name]);
        }

        if ($product->is_sold_out) {
            return __('shop.cart.sold_out', ['name' => $product->name]);
        }

        if ($quantity > $product->maxOrderable()) {
            return __('shop.cart.only_left', ['name' => $product->name, 'count' => $product->maxOrderable()]);
        }

        return null;
    }
}
