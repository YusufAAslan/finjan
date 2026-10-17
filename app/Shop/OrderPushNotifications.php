<?php

namespace App\Shop;

use App\Enums\FulfillmentType;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use App\Push\PushMessage;
use App\Push\PushNotifier;
use Illuminate\Support\Facades\DB;

/**
 * Tells the customer when their online order moves. Like the loyalty messages, nothing is queued
 * unless the surrounding transaction commits, and a push failure never affects the order.
 */
class OrderPushNotifications
{
    public function __construct(private readonly PushNotifier $notifier) {}

    public function statusChanged(Order $order): void
    {
        $event = match (true) {
            $order->status === OrderStatus::Confirmed => 'order_confirmed',
            $order->status === OrderStatus::Ready && $order->fulfillment_type === FulfillmentType::Pickup => 'order_ready',
            $order->status === OrderStatus::OutForDelivery => 'order_out_for_delivery',
            $order->status === OrderStatus::Cancelled => 'order_cancelled',
            default => null,
        };

        if ($event === null || $order->customer_id === null) {
            return;
        }

        $replace = ['number' => $order->number];
        $orderId = $order->id;
        $customerId = $order->customer_id;
        $tag = "order-{$orderId}-{$order->status->value}";

        DB::afterCommit(function () use ($event, $replace, $orderId, $customerId, $tag): void {
            rescue(function () use ($event, $replace, $orderId, $customerId, $tag): void {
                $member = User::query()->find($customerId);
                if ($member === null) {
                    return;
                }

                $this->notifier->notifyMember($member, fn (string $locale) => new PushMessage(
                    title: __("push.events.{$event}.title", $replace, $locale),
                    body: __("push.events.{$event}.body", $replace, $locale),
                    url: '/member/orders/'.$orderId,
                    tag: $tag,
                    lang: $locale,
                ));
            });
        });
    }
}
