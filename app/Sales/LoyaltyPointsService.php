<?php

namespace App\Sales;

use App\Models\LoyaltyPointsHistory;
use App\Models\Order;
use App\Models\User;
use App\Push\LoyaltyPushNotifications;
use Illuminate\Support\Facades\DB;

final class LoyaltyPointsService
{
    public function __construct(private readonly LoyaltyPushNotifications $push) {}

    public function awardForCompletedOrder(Order $order, ?User $actor = null): int
    {
        if (! $order->customer_id) {
            return 0;
        }

        $points = $this->pointsForOrder($order);
        if ($points <= 0) {
            return 0;
        }

        if (LoyaltyPointsHistory::query()->where('order_id', $order->id)->where('type', 'earned')->exists()) {
            return 0;
        }

        $member = User::query()
            ->whereKey($order->customer_id)
            ->where('role', 'member')
            ->where('is_active', true)
            ->first();

        if (! $member) {
            return 0;
        }

        return DB::transaction(function () use ($order, $member, $points, $actor): int {
            if (LoyaltyPointsHistory::query()
                ->where('order_id', $order->id)
                ->where('type', 'earned')
                ->lockForUpdate()
                ->exists()
            ) {
                return 0;
            }

            $lockedMember = User::query()->lockForUpdate()->findOrFail($member->id);
            $newBalance = $lockedMember->points_balance + $points;
            $lockedMember->points_balance = $newBalance;
            $lockedMember->save();

            $entry = LoyaltyPointsHistory::create([
                'user_id' => $lockedMember->id,
                'order_id' => $order->id,
                'points' => $points,
                'type' => 'earned',
                'description' => __('loyalty.order_purchase', ['number' => $order->id]),
                'balance_after' => $newBalance,
                'created_by' => $actor?->id,
            ]);

            $this->push->pointsEarned($entry);

            return $points;
        });
    }

    public function reverseForRefundedOrder(Order $order, ?User $actor = null): int
    {
        $earned = LoyaltyPointsHistory::query()
            ->where('order_id', $order->id)
            ->where('type', 'earned')
            ->where('points', '>', 0)
            ->first();

        if (! $earned) {
            return 0;
        }

        if (LoyaltyPointsHistory::query()
            ->where('order_id', $order->id)
            ->where('type', 'adjusted')
            ->where('points', '<', 0)
            ->exists()
        ) {
            return 0;
        }

        $points = (int) $earned->points;

        return DB::transaction(function () use ($order, $earned, $points, $actor): int {
            $lockedMember = User::query()->lockForUpdate()->findOrFail($earned->user_id);
            $newBalance = max(0, $lockedMember->points_balance - $points);
            $lockedMember->points_balance = $newBalance;
            $lockedMember->save();

            $entry = LoyaltyPointsHistory::create([
                'user_id' => $lockedMember->id,
                'order_id' => $order->id,
                'points' => -$points,
                'type' => 'adjusted',
                'description' => __('loyalty.order_refund', ['number' => $order->id]),
                'balance_after' => $newBalance,
                'created_by' => $actor?->id,
            ]);

            $this->push->pointsReversed($entry);

            return $points;
        });
    }

    private function pointsForOrder(Order $order): int
    {
        $perProduct = (int) config('business.loyalty_points_per_product', 1);
        $quantity = (int) $order->items()->sum('quantity');

        return max(0, $quantity * $perProduct);
    }
}
