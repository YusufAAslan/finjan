<?php

namespace Tests\Feature\Shop;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Reports\ReportPeriod;
use App\Reports\SalesReportService;
use App\Sales\SalesAmounts;
use Illuminate\Support\Facades\DB;

/** Online orders must flow into the existing finance/refund machinery without distorting it. */
class OnlineSalesReportingTest extends ShopTestCase
{
    public function test_open_online_orders_are_not_sales_and_completed_ones_are(): void
    {
        $member = $this->makeUser(['email' => 'm@example.com']);
        $staff = $this->makeUser(['role' => 'staff', 'email' => 's@example.com']);
        $order = $this->placeOrder($member, $this->makeProduct(40000), 1);

        $this->assertSame(0, Order::query()->whereIn('status', OrderStatus::salesValues())->count());

        foreach (['confirmed', 'preparing', 'ready'] as $step) {
            $this->actingAs($staff)->post(route('admin.online-orders.advance', $order->id), ['status' => $step]);
        }
        $this->actingAs($staff)->post(route('admin.online-orders.complete', $order->id), ['cash_received' => 40000]);

        $this->assertSame(1, Order::query()->whereIn('status', OrderStatus::salesValues())->count());
    }

    public function test_report_order_statistics_count_every_open_online_status(): void
    {
        $member = $this->makeUser(['email' => 'm@example.com']);
        $staff = $this->makeUser(['role' => 'staff', 'email' => 's@example.com']);
        $order = $this->placeOrder($member, $this->makeProduct(40000), 1);

        foreach (['confirmed', 'preparing'] as $step) {
            $this->actingAs($staff)->post(route('admin.online-orders.advance', $order->id), ['status' => $step]);
        }
        $this->assertSame(OrderStatus::Preparing, $order->fresh()->status);

        $stats = app(SalesReportService::class)->orderStatistics(
            ReportPeriod::fromDates(now()->subDay()->toDateString(), now()->addDay()->toDateString()),
            ['average_order_value' => 0],
        );

        $this->assertSame(1, $stats['pending']);
        $this->assertSame(1, $stats['total']);
    }

    public function test_completed_delivery_order_can_be_refunded_like_any_sale(): void
    {
        $member = $this->makeUser(['email' => 'm@example.com']);
        $staff = $this->makeUser(['role' => 'staff', 'email' => 's@example.com']);
        $address = $this->makeAddress($member);
        $order = $this->placeOrder($member, $this->makeProduct(40000), 1, ['fulfillment_type' => 'delivery', 'address_id' => $address->id]);

        foreach (['confirmed', 'preparing', 'ready', 'out_for_delivery'] as $step) {
            $this->actingAs($staff)->post(route('admin.online-orders.advance', $order->id), ['status' => $step]);
        }
        $this->actingAs($staff)->post(route('admin.online-orders.complete', $order->id), ['cash_received' => 45000])
            ->assertSessionHasNoErrors();

        // The refund screen resolves completed sales by id, so the online order must be reachable there.
        $this->actingAs($staff)->get(route('admin.refunds.show', $order->id))->assertOk();
    }

    public function test_delivery_fee_is_not_counted_as_product_revenue(): void
    {
        $member = $this->makeUser(['email' => 'm@example.com']);
        $staff = $this->makeUser(['role' => 'staff', 'email' => 's@example.com']);
        $address = $this->makeAddress($member);
        $order = $this->placeOrder($member, $this->makeProduct(30000), 1, ['fulfillment_type' => 'delivery', 'address_id' => $address->id]);

        foreach (['confirmed', 'preparing', 'ready', 'out_for_delivery'] as $step) {
            $this->actingAs($staff)->post(route('admin.online-orders.advance', $order->id), ['status' => $step]);
        }
        $this->actingAs($staff)->post(route('admin.online-orders.complete', $order->id), ['cash_received' => 35000]);

        $revenue = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.id', $order->id)
            ->selectRaw('SUM('.SalesAmounts::itemNetRevenueSql().') AS revenue')
            ->value('revenue');

        $this->assertEqualsWithDelta(30000, (float) $revenue, 0.01);
        $this->assertSame('35000.00', $order->fresh()->total_amount);
    }
}
