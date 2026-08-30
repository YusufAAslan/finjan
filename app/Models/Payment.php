<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Sales\SalesAmounts;
use DomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'method',
        'status',
        'amount',
        'refunded_amount',
        'paid_at',
        'provider',
        'transaction_id',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'method' => PaymentMethod::class,
            'status' => PaymentStatus::class,
            'amount' => 'decimal:2',
            'refunded_amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Payment $payment): void {
            $amount = round((float) $payment->amount, 2);
            $refunded = round((float) $payment->refunded_amount, 2);

            if ($amount <= 0) {
                throw new DomainException('Payment amount must be greater than zero.');
            }

            if ($refunded < 0 || $refunded > $amount) {
                throw new DomainException('Payment refund must be between zero and the paid amount.');
            }

            if (
                in_array($payment->status?->value, PaymentStatus::successfulValues(), true)
                && ! $payment->paid_at
            ) {
                throw new DomainException('Successful payments require a payment time.');
            }
        });
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function getNetAmountAttribute(): string
    {
        return number_format(
            SalesAmounts::paymentNet((float) $this->amount, (float) $this->refunded_amount),
            2,
            '.',
            '',
        );
    }

    public function refundableRemaining(): float
    {
        return SalesAmounts::paymentNet((float) $this->amount, (float) $this->refunded_amount);
    }

    public function isRefundable(): bool
    {
        return in_array($this->status, [PaymentStatus::Paid, PaymentStatus::Refunded], true)
            && $this->refundableRemaining() > 0;
    }
}
