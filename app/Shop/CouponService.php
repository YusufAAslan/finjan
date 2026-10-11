<?php

namespace App\Shop;

use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\User;
use Illuminate\Validation\ValidationException;

final class CouponService
{
    /** Looks a code up and checks it against the cart; throws a field error when unusable. */
    public function resolve(string $code, ?User $user, float $subtotal): Coupon
    {
        $coupon = Coupon::query()->where('code', Coupon::normalize($code))->first();

        $problem = $coupon === null
            ? __('shop.coupon.invalid')
            : $this->problem($coupon, $user, $subtotal);

        if ($problem !== null) {
            throw ValidationException::withMessages(['code' => $problem]);
        }

        return $coupon;
    }

    /** Why a coupon cannot be used for this member and subtotal, or null when it can. */
    public function problem(Coupon $coupon, ?User $user, float $subtotal): ?string
    {
        if (! $coupon->is_active) {
            return __('shop.coupon.invalid');
        }

        if ($coupon->starts_at !== null && $coupon->starts_at->isFuture()) {
            return __('shop.coupon.not_started');
        }

        if ($coupon->expires_at !== null && $coupon->expires_at->isPast()) {
            return __('shop.coupon.expired');
        }

        if ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit) {
            return __('shop.coupon.exhausted');
        }

        if ($user !== null && $coupon->per_user_limit !== null) {
            $used = CouponRedemption::query()
                ->where('coupon_id', $coupon->id)
                ->where('user_id', $user->id)
                ->count();

            if ($used >= $coupon->per_user_limit) {
                return __('shop.coupon.already_used');
            }
        }

        if ($subtotal < (float) $coupon->min_subtotal) {
            return __('shop.coupon.min_subtotal', ['amount' => number_format((float) $coupon->min_subtotal)]);
        }

        return null;
    }

    /**
     * Discount in currency. Always leaves at least one currency unit payable, because a payment
     * must be greater than zero.
     */
    public function discount(Coupon $coupon, float $subtotal): float
    {
        return round(max(0, min($coupon->discountFor($subtotal), $subtotal - 1)), 2);
    }
}
