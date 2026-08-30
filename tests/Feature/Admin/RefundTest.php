<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Reports\ReportPeriod;
use App\Reports\SalesReportService;
use Tests\AuditTestCase;

class RefundTest extends AuditTestCase
{
    public function test_admin_and_staff_can_access_refunds_but_member_and_guest_cannot(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $staff = $this->makeUser(['role' => 'staff']);
        $member = $this->makeUser(['role' => 'member']);
        $order = $this->makeCompletedOrder($staff, $this->makeProduct(75000));

        $this->get(route('admin.refunds.index'))->assertRedirect(route('login'));
        $this->actingAs($member)->get(route('admin.refunds.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.refunds.index'))->assertOk();
        $this->actingAs($staff)->get(route('admin.refunds.index'))->assertOk();

        $this->actingAs($member)->get(route('admin.refunds.show', $order))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.refunds.show', $order))->assertOk();

        $this->withSession(['locale' => 'ar'])
            ->actingAs($staff)
            ->get(route('admin.refunds.index'))
            ->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('الاسترداد');
    }

    public function test_pending_orders_are_not_accessible_via_refund_routes(): void
    {
        $staff = $this->makeUser(['role' => 'staff']);
        $order = $this->makePendingOrder($staff, $this->makeProduct(75000));

        $this->actingAs($staff)->get(route('admin.refunds.show', $order))->assertNotFound();
        $this->actingAs($staff)->post(route('admin.refunds.store', $order), [
            'payment_id' => 1,
            'refund_amount' => 1000,
        ])->assertNotFound();
    }

    public function test_index_lists_completed_sales_and_supports_order_search(): void
    {
        $staff = $this->makeUser(['role' => 'staff', 'name' => 'Sara Staff']);
        $order = $this->makeCompletedOrder($staff, $this->makeProduct(90000));

        $this->actingAs($staff)->get(route('admin.refunds.index'))
            ->assertOk()
            ->assertSee('#'.$order->id)
            ->assertSee('Sara Staff');

        $this->actingAs($staff)->get(route('admin.refunds.index', ['search' => (string) $order->id]))
            ->assertOk()
            ->assertSee('#'.$order->id);

        $this->actingAs($staff)->get(route('admin.refunds.index', ['search' => '999999']))
            ->assertOk()
            ->assertDontSee('#'.$order->id);
    }

    public function test_partial_refund_updates_order_and_reports(): void
    {
        $staff = $this->makeUser(['role' => 'staff']);
        $order = $this->makeCompletedOrder($staff, $this->makeProduct(100000));
        $payment = $order->payments->first();

        $this->actingAs($staff)->from(route('admin.refunds.show', $order))->post(route('admin.refunds.store', $order), [
            'payment_id' => $payment->id,
            'refund_amount' => 30000,
        ])->assertRedirect(route('admin.refunds.show', $order))
            ->assertSessionHas('success');

        $order->refresh();
        $this->assertSame(OrderStatus::Completed, $order->status);
        $this->assertSame('30000.00', $order->refunded_amount);
        $this->assertSame(PaymentStatus::Paid, $order->payments->first()->status);

        $report = app(SalesReportService::class)->summary(
            ReportPeriod::fromDates(now()->toDateString(), now()->toDateString()),
        );
        $this->assertSame(100000.0, $report['gross_sales']);
        $this->assertSame(30000.0, $report['refunds']);
        $this->assertSame(70000.0, $report['net_sales']);
    }

    public function test_full_refund_marks_order_and_payment_refunded(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $order = $this->makeCompletedOrder($admin, $this->makeProduct(50000));
        $payment = $order->payments->first();

        $this->actingAs($admin)->post(route('admin.refunds.store', $order), [
            'payment_id' => $payment->id,
            'refund_amount' => 50000,
        ])->assertRedirect(route('admin.refunds.show', $order))
            ->assertSessionHas('success');

        $order->refresh();
        $this->assertSame(OrderStatus::Refunded, $order->status);
        $this->assertSame('50000.00', $order->refunded_amount);
        $this->assertSame(PaymentStatus::Refunded, $order->payments->first()->status);
    }

    public function test_refund_amount_cannot_exceed_remaining_balance(): void
    {
        $staff = $this->makeUser(['role' => 'staff']);
        $order = $this->makeCompletedOrder($staff, $this->makeProduct(80000));
        $payment = $order->payments->first();

        $this->actingAs($staff)->from(route('admin.refunds.show', $order))->post(route('admin.refunds.store', $order), [
            'payment_id' => $payment->id,
            'refund_amount' => 90000,
        ])->assertRedirect(route('admin.refunds.show', $order))
            ->assertSessionHasErrors('refund_amount');

        $this->assertSame('0.00', $order->fresh()->refunded_amount);
    }

    public function test_payment_must_belong_to_order(): void
    {
        $staff = $this->makeUser(['role' => 'staff']);
        $order = $this->makeCompletedOrder($staff, $this->makeProduct(60000));
        $otherOrder = $this->makeCompletedOrder($staff, $this->makeProduct(40000));
        $foreignPayment = $otherOrder->payments->first();

        $this->actingAs($staff)->from(route('admin.refunds.show', $order))->post(route('admin.refunds.store', $order), [
            'payment_id' => $foreignPayment->id,
            'refund_amount' => 1000,
        ])->assertRedirect(route('admin.refunds.show', $order))
            ->assertSessionHasErrors('payment_id');

        $this->assertSame('0.00', $order->fresh()->refunded_amount);
    }

    public function test_fully_refunded_order_rejects_additional_refunds(): void
    {
        $staff = $this->makeUser(['role' => 'staff']);
        $order = $this->makeCompletedOrder($staff, $this->makeProduct(25000));
        $payment = $order->payments->first();

        $this->actingAs($staff)->post(route('admin.refunds.store', $order), [
            'payment_id' => $payment->id,
            'refund_amount' => 25000,
        ])->assertRedirect(route('admin.refunds.show', $order));

        $this->actingAs($staff)->from(route('admin.refunds.show', $order))->post(route('admin.refunds.store', $order), [
            'payment_id' => $payment->id,
            'refund_amount' => 1,
        ])->assertRedirect(route('admin.refunds.show', $order))
            ->assertSessionHasErrors('refund_amount');
    }
}
