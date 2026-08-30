<?php

namespace Tests\Unit;

use App\Sales\SalesAmounts;
use PHPUnit\Framework\TestCase;

class SalesAmountsTest extends TestCase
{
    public function test_order_and_payment_net_amounts_follow_business_rules(): void
    {
        $this->assertSame(70.0, SalesAmounts::orderNet(100.0, 30.0));
        $this->assertSame(0.0, SalesAmounts::orderNet(100.0, 100.0));
        $this->assertSame(0.0, SalesAmounts::orderNet(100.0, 150.0));
        $this->assertSame(45.0, SalesAmounts::paymentNet(50.0, 5.0));
    }

    public function test_sql_fragments_encode_the_same_net_rules(): void
    {
        $this->assertStringContainsString('total_amount > refunded_amount', SalesAmounts::orderNetSql());
        $this->assertStringContainsString('payments.amount > payments.refunded_amount', SalesAmounts::paymentNetSql());
        $this->assertStringContainsString('orders.subtotal > 0', SalesAmounts::itemNetRevenueSql());
    }
}
