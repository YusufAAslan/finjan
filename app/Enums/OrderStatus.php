<?php

namespace App\Enums;

/**
 * Order lifecycle.
 *
 *   POS (in store):  pending → completed
 *   Online pickup:   pending → confirmed → preparing → ready → completed
 *   Online delivery: pending → confirmed → preparing → ready → out_for_delivery → completed
 *   Any open status may be cancelled; completed orders can only be refunded.
 */
enum OrderStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Preparing = 'preparing';
    case Ready = 'ready';
    case OutForDelivery = 'out_for_delivery';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';

    /**
     * Statuses whose completed transactions contribute to sales reporting.
     *
     * @return array<int, string>
     */
    public static function salesValues(): array
    {
        return [
            self::Completed->value,
            self::Refunded->value,
        ];
    }

    /**
     * Statuses of an order that is still being handled (not paid, not closed).
     *
     * @return array<int, string>
     */
    public static function openValues(): array
    {
        return [
            self::Pending->value,
            self::Confirmed->value,
            self::Preparing->value,
            self::Ready->value,
            self::OutForDelivery->value,
        ];
    }

    public function isOpen(): bool
    {
        return in_array($this->value, self::openValues(), true);
    }

    /**
     * The single "next" step staff move an online order to (completion is a separate cash step).
     */
    public function next(?FulfillmentType $type): ?self
    {
        return match ($this) {
            self::Pending => self::Confirmed,
            self::Confirmed => self::Preparing,
            self::Preparing => self::Ready,
            self::Ready => $type === FulfillmentType::Delivery ? self::OutForDelivery : null,
            default => null,
        };
    }

    public function label(): string
    {
        return __('shop.status.'.$this->value);
    }

    /** Bootstrap colour name used for the status badge. */
    public function colour(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Confirmed, self::Preparing => 'info',
            self::Ready, self::OutForDelivery => 'primary',
            self::Completed => 'success',
            self::Cancelled => 'secondary',
            self::Refunded => 'dark',
        };
    }
}
