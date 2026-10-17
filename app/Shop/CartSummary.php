<?php

namespace App\Shop;

use App\Enums\FulfillmentType;
use App\Models\Coupon;
use Illuminate\Support\Collection;

/** A priced snapshot of a cart: what the customer would pay right now. */
final class CartSummary
{
    /**
     * @param  Collection<int, CartLine>  $lines
     */
    public function __construct(
        public readonly Collection $lines,
        public readonly float $subtotal,
        public readonly float $discount,
        public readonly float $deliveryFee,
        public readonly float $total,
        public readonly FulfillmentType $fulfillment,
        public readonly ?Coupon $coupon,
        /** Why the coupon attached to the cart is not applied (null when fine or none). */
        public readonly ?string $couponProblem,
        public readonly bool $freeDelivery,
    ) {}

    public function isEmpty(): bool
    {
        return $this->lines->isEmpty();
    }

    public function itemCount(): int
    {
        return (int) $this->lines->sum('quantity');
    }

    /** @return Collection<int, string> */
    public function issues(): Collection
    {
        return $this->lines->pluck('issue')->filter()->values();
    }

    public function canCheckout(): bool
    {
        return ! $this->isEmpty() && $this->issues()->isEmpty() && $this->couponProblem === null;
    }
}
