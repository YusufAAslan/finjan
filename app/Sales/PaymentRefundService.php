<?php

namespace App\Sales;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PaymentRefundService
{
    public function __construct(private readonly LoyaltyPointsService $loyaltyPoints) {}

    public function refund(Payment $payment, float $amount): Order
    {
        return DB::transaction(function () use ($payment, $amount): Order {
            $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $order = Order::query()->lockForUpdate()->findOrFail($lockedPayment->order_id);
            $refund = round($amount, 2);
            $remaining = $lockedPayment->refundableRemaining();

            if (
                ! in_array($order->status, [OrderStatus::Completed, OrderStatus::Refunded], true)
                || ! $order->completed_at
                ||
                ! in_array($lockedPayment->status, [PaymentStatus::Paid, PaymentStatus::Refunded], true)
                || $refund <= 0
                || $refund > $remaining
            ) {
                throw ValidationException::withMessages([
                    'refund_amount' => __('checkout.validation.invalid_refund'),
                ]);
            }

            $lockedPayment->refunded_amount = (float) $lockedPayment->refunded_amount + $refund;
            $lockedPayment->status = (float) $lockedPayment->refunded_amount >= (float) $lockedPayment->amount
                ? PaymentStatus::Refunded
                : PaymentStatus::Paid;
            $lockedPayment->save();

            $order->refunded_amount = (float) $order->payments()->sum('refunded_amount');
            $order->status = (float) $order->refunded_amount >= (float) $order->total_amount
                ? OrderStatus::Refunded
                : OrderStatus::Completed;
            $order->save();

            if ($order->status === OrderStatus::Refunded) {
                $this->loyaltyPoints->reverseForRefundedOrder($order->fresh(['items']));
            }

            return $order->fresh(['payments']);
        }, 3);
    }
}
