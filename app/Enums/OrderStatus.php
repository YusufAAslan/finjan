<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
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
}
