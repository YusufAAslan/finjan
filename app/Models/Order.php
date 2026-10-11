<?php

namespace App\Models;

use App\Enums\FulfillmentType;
use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Sales\SalesAmounts;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\Builder as QueryBuilder;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'customer_id',
        'channel',
        'fulfillment_type',
        'status',
        'subtotal',
        'discount_amount',
        'delivery_fee',
        'refunded_amount',
        'completed_at',
        'delivery_address',
        'coupon_id',
        'coupon_code',
        'customer_note',
        'placed_at',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'channel' => OrderChannel::class,
            'fulfillment_type' => FulfillmentType::class,
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'refunded_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'delivery_address' => 'array',
            'completed_at' => 'datetime',
            'placed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Order $order): void {
            $subtotal = round((float) $order->subtotal, 2);
            $discount = round((float) $order->discount_amount, 2);
            $delivery = round((float) $order->delivery_fee, 2);
            $refund = round((float) $order->refunded_amount, 2);
            // Total = what the customer pays: goods minus discount, plus delivery.
            $total = round($subtotal - $discount + $delivery, 2);

            if ($subtotal < 0 || $discount < 0 || $delivery < 0 || $refund < 0) {
                throw new DomainException('Order financial amounts cannot be negative.');
            }

            if ($discount > $subtotal) {
                throw new DomainException('Order discount cannot exceed its subtotal.');
            }

            if ($refund > $total) {
                throw new DomainException('Order refund cannot exceed its discounted total.');
            }

            if (in_array($order->status?->value, OrderStatus::salesValues(), true)) {
                $paid = $order->exists
                    ? (float) $order->payments()
                        ->whereIn('status', PaymentStatus::successfulValues())
                        ->sum('amount')
                    : 0;

                if (! $order->completed_at || $paid < $total) {
                    throw new DomainException('Completed sales require confirmed payments covering the order total.');
                }
            }

            $order->total_amount = $total;
        });
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('created_at')->orderBy('id');
    }

    /** Customer-facing order reference, e.g. FJ-000042. */
    public function getNumberAttribute(): string
    {
        return 'FJ-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    public function isOnline(): bool
    {
        return $this->channel === OrderChannel::Online;
    }

    public function scopeOnline(Builder $query): void
    {
        $query->where('channel', OrderChannel::Online->value);
    }

    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', OrderStatus::openValues());
    }

    public function recalculateTotals(float $discountAmount = 0, ?float $deliveryFee = null): void
    {
        $this->subtotal = $this->items()->sum('line_total');
        $this->discount_amount = $discountAmount;
        if ($deliveryFee !== null) {
            $this->delivery_fee = $deliveryFee;
        }
        $this->save();
    }

    public function getNetAmountAttribute(): string
    {
        return number_format(
            SalesAmounts::orderNet((float) $this->total_amount, (float) $this->refunded_amount),
            2,
            '.',
            '',
        );
    }

    public function refundableRemaining(): float
    {
        return SalesAmounts::orderNet((float) $this->total_amount, (float) $this->refunded_amount);
    }

    public function scopeCompletedSales(Builder $query, bool $requireSuccessfulPayment = false): void
    {
        $query->whereIn('status', OrderStatus::salesValues())
            ->whereNotNull('completed_at');

        if ($requireSuccessfulPayment) {
            $query->whereHas('payments', fn (Builder $payment) => $payment
                ->whereIn('status', PaymentStatus::successfulValues()));
        }
    }

    public static function constrainReportableSales(QueryBuilder $query, string $table = 'orders'): void
    {
        $query->whereIn("{$table}.status", OrderStatus::salesValues())
            ->whereNotNull("{$table}.completed_at")
            ->whereExists(function (QueryBuilder $sub) use ($table): void {
                $sub->selectRaw('1')
                    ->from('payments')
                    ->whereColumn('payments.order_id', "{$table}.id")
                    ->whereIn('payments.status', PaymentStatus::successfulValues());
            });
    }

    public function isRefundable(): bool
    {
        return in_array($this->status, [OrderStatus::Completed, OrderStatus::Refunded], true)
            && $this->completed_at !== null
            && $this->refundableRemaining() > 0;
    }
}
