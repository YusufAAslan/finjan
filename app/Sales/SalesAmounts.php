<?php

namespace App\Sales;

/**
 * Shared financial amount helpers for orders and payments.
 *
 * Gross  = subtotal (report aggregates only)
 * Total  = subtotal - discount
 * Net    = total - refunded_amount
 */
final class SalesAmounts
{
    public static function orderNet(float $total, float $refunded): float
    {
        return max(0, round($total - $refunded, 2));
    }

    public static function paymentNet(float $amount, float $refunded): float
    {
        return max(0, round($amount - $refunded, 2));
    }

    public static function orderNetSql(
        string $totalColumn = 'total_amount',
        string $refundedColumn = 'refunded_amount',
    ): string {
        return "CASE WHEN {$totalColumn} > {$refundedColumn} THEN {$totalColumn} - {$refundedColumn} ELSE 0 END";
    }

    public static function paymentNetSql(
        string $amountColumn = 'payments.amount',
        string $refundedColumn = 'payments.refunded_amount',
    ): string {
        return "CASE WHEN {$amountColumn} > {$refundedColumn} THEN {$amountColumn} - {$refundedColumn} ELSE 0 END";
    }

    public static function orderHasNetRemainingSql(
        string $totalColumn = 'orders.total_amount',
        string $refundedColumn = 'orders.refunded_amount',
    ): string {
        return "{$totalColumn} > {$refundedColumn}";
    }

    public static function itemNetRevenueSql(
        string $subtotalColumn = 'orders.subtotal',
        string $totalColumn = 'orders.total_amount',
        string $refundedColumn = 'orders.refunded_amount',
        string $lineTotalColumn = 'order_items.line_total',
    ): string {
        $hasNet = self::orderHasNetRemainingSql($totalColumn, $refundedColumn);

        return "CASE WHEN {$subtotalColumn} > 0 AND {$hasNet}
            THEN {$lineTotalColumn} * ({$totalColumn} - {$refundedColumn}) / {$subtotalColumn}
            ELSE 0 END";
    }
}
