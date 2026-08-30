<?php

namespace App\Http\Requests\Admin;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class RefundRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isAdmin() || $user->isStaff());
    }

    public function rules(): array
    {
        /** @var Order $order */
        $order = $this->route('order');

        return [
            'payment_id' => [
                'required',
                'integer',
                Rule::exists('payments', 'id')->where(function ($query) use ($order): void {
                    $query->where('order_id', $order->id)
                        ->whereIn('status', PaymentStatus::successfulValues());
                }),
            ],
            'refund_amount' => ['required', 'numeric', 'gt:0'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var Order $order */
            $order = $this->route('order');

            if (! $order->isRefundable()) {
                $validator->errors()->add('refund_amount', __('refunds.validation.not_refundable'));

                return;
            }

            $payment = Payment::query()
                ->where('order_id', $order->id)
                ->find($this->input('payment_id'));

            if (! $payment instanceof Payment || ! $payment->isRefundable()) {
                $validator->errors()->add('payment_id', __('refunds.validation.invalid_payment'));

                return;
            }

            $amount = round((float) $this->input('refund_amount'), 2);
            $remaining = $payment->refundableRemaining();

            if ($amount > $remaining) {
                $validator->errors()->add(
                    'refund_amount',
                    __('refunds.validation.exceeds_remaining', ['amount' => number_format($remaining, 2)]),
                );
            }
        });
    }

    public function attributes(): array
    {
        return [
            'payment_id' => __('refunds.payment'),
            'refund_amount' => __('refunds.refund_amount'),
        ];
    }
}
