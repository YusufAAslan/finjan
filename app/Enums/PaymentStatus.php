<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed';
    case Refunded = 'refunded';

    /**
     * A refunded payment was successfully paid before money was returned.
     *
     * @return array<int, string>
     */
    public static function successfulValues(): array
    {
        return [
            self::Paid->value,
            self::Refunded->value,
        ];
    }
}
