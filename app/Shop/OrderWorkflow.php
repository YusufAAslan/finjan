<?php

namespace App\Shop;

use App\Enums\FulfillmentType;
use App\Enums\OrderStatus;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Sales\CashPaymentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Moves online orders through their lifecycle. Every change takes a row lock, checks that the
 * move is allowed from the status the order is really in, and writes a status-history row.
 */
final class OrderWorkflow
{
    public function __construct(
        private readonly CashPaymentService $cashPayments,
        private readonly OrderPushNotifications $push,
    ) {}

    /** Staff step: pending → confirmed → preparing → ready → out for delivery. */
    public function advance(Order $order, OrderStatus $to, User $actor, ?string $note = null): Order
    {
        $this->assertStaff($actor);

        return DB::transaction(function () use ($order, $to, $actor, $note): Order {
            $locked = $this->lockOnline($order);

            if ($locked->status->next($locked->fulfillment_type) !== $to) {
                throw ValidationException::withMessages(['status' => __('shop.workflow.invalid_transition')]);
            }

            $from = $locked->status;
            $locked->status = $to;
            $locked->save();

            $this->log($locked, $from, $to, $actor, $note);
            $this->push->statusChanged($locked);

            return $locked->fresh();
        }, 3);
    }

    /** Hand-over: the customer pays cash, the sale completes and loyalty points are awarded. */
    public function complete(Order $order, User $actor, float $cashReceived): Order
    {
        $this->assertStaff($actor);

        return DB::transaction(function () use ($order, $actor, $cashReceived): Order {
            $locked = $this->lockOnline($order);

            $readyToHandOver = $locked->fulfillment_type === FulfillmentType::Delivery
                ? OrderStatus::OutForDelivery
                : OrderStatus::Ready;

            if ($locked->status !== $readyToHandOver) {
                throw ValidationException::withMessages(['status' => __('shop.workflow.not_ready_to_complete')]);
            }

            $from = $locked->status;
            $this->cashPayments->confirm($locked, $actor, $cashReceived);
            $this->log($locked, $from, OrderStatus::Completed, $actor, null);

            return $locked->fresh(['payments', 'items']);
        }, 3);
    }

    /**
     * Staff may cancel any open online order. A member may cancel only their own order and only
     * while it is still pending (before the café has started working on it).
     */
    public function cancel(Order $order, User $actor, ?string $reason = null): Order
    {
        return DB::transaction(function () use ($order, $actor, $reason): Order {
            $locked = $this->lockOnline($order);
            $byStaff = $actor->is_active && ($actor->isStaff() || $actor->isAdmin());
            $byOwner = $actor->isMember() && $locked->customer_id === $actor->id;

            if (! $byStaff && ! ($byOwner && $locked->status === OrderStatus::Pending)) {
                throw ValidationException::withMessages(['status' => __('shop.workflow.cannot_cancel')]);
            }

            if (! $locked->status->isOpen()) {
                throw ValidationException::withMessages(['status' => __('shop.workflow.cannot_cancel')]);
            }

            $from = $locked->status;
            $reason = $reason !== null && trim($reason) !== '' ? trim($reason) : null;

            $this->restock($locked);
            $this->releaseCoupon($locked);

            $locked->status = OrderStatus::Cancelled;
            $locked->cancelled_at = now();
            $locked->cancellation_reason = $reason;
            $locked->save();

            $this->log($locked, $from, OrderStatus::Cancelled, $actor, $reason);

            if ($byStaff) {
                $this->push->statusChanged($locked);
            }

            return $locked->fresh();
        }, 3);
    }

    private function lockOnline(Order $order): Order
    {
        $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

        if (! $locked->isOnline()) {
            throw ValidationException::withMessages(['status' => __('shop.workflow.not_online')]);
        }

        return $locked;
    }

    private function assertStaff(User $actor): void
    {
        if (! $actor->is_active || (! $actor->isStaff() && ! $actor->isAdmin())) {
            throw ValidationException::withMessages(['status' => __('shop.workflow.staff_only')]);
        }
    }

    private function log(Order $order, OrderStatus $from, OrderStatus $to, User $actor, ?string $note): void
    {
        $order->statusHistory()->create([
            'from_status' => $from,
            'to_status' => $to,
            'user_id' => $actor->id,
            'note' => $note,
        ]);
    }

    /** Puts the reserved units back for products that track stock. */
    private function restock(Order $order): void
    {
        $order->items()
            ->whereNotNull('product_id')
            ->orderBy('product_id')
            ->get()
            ->each(function ($item): void {
                Product::query()
                    ->whereKey($item->product_id)
                    ->whereNotNull('stock_quantity')
                    ->increment('stock_quantity', $item->quantity);
            });

        // The query-builder increment fires no model events, so refresh the menu's cached stock here.
        Product::forgetCatalog();
    }

    /** A cancelled order must not use up the customer's or the coupon's allowance. */
    private function releaseCoupon(Order $order): void
    {
        $redemption = CouponRedemption::query()->where('order_id', $order->id)->first();
        if ($redemption === null) {
            return;
        }

        Coupon::query()->whereKey($redemption->coupon_id)->where('used_count', '>', 0)->decrement('used_count');
        $redemption->delete();
    }
}
