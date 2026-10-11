<?php

namespace App\Sales;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CashPaymentService
{
    public function __construct(private readonly LoyaltyPointsService $loyaltyPoints) {}

    public function confirm(
        Order $order,
        User $cashier,
        float $cashReceived,
        ?CarbonInterface $paidAt = null,
    ): Payment {
        return DB::transaction(function () use ($order, $cashier, $cashReceived, $paidAt): Payment {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! $cashier->is_active || (! $cashier->isStaff() && ! $cashier->isAdmin())) {
                throw ValidationException::withMessages([
                    'cash_received' => __('checkout.validation.cashier_required'),
                ]);
            }

            // In-store sales are paid while pending; online orders are paid on hand-over, after
            // staff have moved them through confirmed / preparing / ready.
            if (! $lockedOrder->status->isOpen()) {
                throw ValidationException::withMessages([
                    'cash_received' => __('checkout.validation.order_not_pending'),
                ]);
            }

            if ($lockedOrder->items()->doesntExist()) {
                throw ValidationException::withMessages([
                    'items' => __('checkout.validation.items_required'),
                ]);
            }

            $total = (float) $lockedOrder->total_amount;
            $received = round($cashReceived, 2);

            if ($received < $total) {
                throw ValidationException::withMessages([
                    'cash_received' => __('checkout.validation.insufficient_cash', [
                        'amount' => number_format($total, 2),
                    ]),
                ]);
            }

            if ($lockedOrder->payments()->whereIn('status', PaymentStatus::successfulValues())->exists()) {
                throw ValidationException::withMessages([
                    'cash_received' => __('checkout.validation.already_paid'),
                ]);
            }

            $paidAt ??= now();
            $payment = $lockedOrder->payments()->create([
                'method' => PaymentMethod::Cash,
                'status' => PaymentStatus::Paid,
                'amount' => $total,
                'refunded_amount' => 0,
                'paid_at' => $paidAt,
                'metadata' => [
                    'cash_received' => $received,
                    'change_given' => round($received - $total, 2),
                ],
            ]);

            $lockedOrder->employee_id = $cashier->id;
            $lockedOrder->status = OrderStatus::Completed;
            $lockedOrder->completed_at = $paidAt;
            $lockedOrder->save();

            $this->loyaltyPoints->awardForCompletedOrder($lockedOrder->fresh(['items']), $cashier);

            return $payment->fresh();
        }, 3);
    }
}
