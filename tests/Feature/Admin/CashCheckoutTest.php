<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Reports\ReportPeriod;
use App\Reports\SalesReportService;
use App\Sales\CashPaymentService;
use App\Sales\PaymentRefundService;
use Illuminate\Validation\ValidationException;
use Tests\AuditTestCase;

class CashCheckoutTest extends AuditTestCase
{
    public function test_admin_and_staff_can_access_checkout_but_member_and_guest_cannot(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $staff = $this->makeUser(['role' => 'staff']);
        $member = $this->makeUser(['role' => 'member']);

        $this->get(route('admin.checkout.index'))->assertRedirect(route('login'));
        $this->actingAs($member)->get(route('admin.checkout.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.checkout.index'))->assertOk();
        $this->actingAs($staff)->get(route('admin.checkout.index'))->assertOk();
        $this->withSession(['locale' => 'ar'])
            ->actingAs($staff)
            ->get(route('admin.checkout.index'))
            ->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('الدفع النقدي');
    }

    public function test_member_cannot_submit_checkout(): void
    {
        $member = $this->makeUser(['role' => 'member']);
        $product = $this->makeProduct(50000);

        $this->actingAs($member)->post(route('admin.checkout.store'), [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
            'discount_amount' => 0,
            'cash_received' => 50000,
        ])->assertForbidden();
    }

    public function test_pending_order_can_be_atomically_paid_with_cash(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $staff = $this->makeUser(['role' => 'staff']);
        $product = $this->makeProduct(75000);
        $order = $this->makePendingOrder($admin, $product, 1, 5000);

        $payment = app(CashPaymentService::class)->confirm($order, $staff, 100000);

        $this->assertSame(PaymentMethod::Cash, $payment->method);
        $this->assertSame(PaymentStatus::Paid, $payment->status);
        $this->assertSame('70000.00', $payment->amount);
        $this->assertEquals(30000.0, $payment->metadata['change_given']);
        $this->assertSame(OrderStatus::Completed, $order->fresh()->status);
        $this->assertNotNull($order->fresh()->completed_at);
        $this->assertSame($staff->id, $order->fresh()->employee_id);
    }

    public function test_checkout_creates_items_payment_and_reported_employee_sale(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $staff = $this->makeUser(['role' => 'staff']);
        $product = $this->makeProduct(50000);

        $this->actingAs($staff)->post(route('admin.checkout.store'), [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2],
            ],
            'discount_amount' => 10000,
            'cash_received' => 100000,
        ])->assertRedirect(route('admin.checkout.index'))
            ->assertSessionHas('success');

        $order = Order::with('payments', 'items')->sole();
        $this->assertSame($staff->id, $order->employee_id);
        $this->assertSame(OrderStatus::Completed, $order->status);
        $this->assertSame('100000.00', $order->subtotal);
        $this->assertSame('10000.00', $order->discount_amount);
        $this->assertSame('90000.00', $order->total_amount);
        $this->assertCount(1, $order->payments);
        $this->assertSame(PaymentStatus::Paid, $order->payments->first()->status);

        $period = ReportPeriod::fromDates(now()->toDateString(), now()->toDateString());
        $report = app(SalesReportService::class)->dashboard($period);
        $this->assertSame(90000.0, $report['summary']['net_sales']);
        $this->assertSame($staff->id, $report['employee_sales'][0]['employee_id']);
        $this->assertSame(90000.0, $report['payment_methods'][0]['amount']);

        $this->actingAs($admin)->getJson(route('admin.reports.data', [
            'start_date' => now()->toDateString(),
            'end_date' => now()->toDateString(),
        ]))->assertOk()->assertJsonPath('data.summary.net_sales', 90000);
    }

    public function test_insufficient_cash_rolls_back_entire_checkout(): void
    {
        $staff = $this->makeUser(['role' => 'staff']);
        $product = $this->makeProduct(75000);

        $this->actingAs($staff)->from(route('admin.checkout.index'))->post(route('admin.checkout.store'), [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
            'discount_amount' => 0,
            'cash_received' => 50000,
        ])->assertRedirect(route('admin.checkout.index'))
            ->assertSessionHasErrors('cash_received');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_discount_cannot_equal_or_exceed_subtotal(): void
    {
        $staff = $this->makeUser(['role' => 'staff']);
        $product = $this->makeProduct(50000);

        $this->actingAs($staff)->from(route('admin.checkout.index'))->post(route('admin.checkout.store'), [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
            'discount_amount' => 50000,
            'cash_received' => 50000,
        ])->assertRedirect(route('admin.checkout.index'))
            ->assertSessionHasErrors('discount_amount');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_duplicate_products_are_rejected(): void
    {
        $staff = $this->makeUser(['role' => 'staff']);
        $product = $this->makeProduct(50000);

        $this->actingAs($staff)->from(route('admin.checkout.index'))->post(route('admin.checkout.store'), [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
                ['product_id' => $product->id, 'quantity' => 2],
            ],
            'discount_amount' => 0,
            'cash_received' => 150000,
        ])->assertRedirect(route('admin.checkout.index'))
            ->assertSessionHasErrors('items.1.product_id');
    }

    public function test_inactive_product_is_rejected(): void
    {
        $staff = $this->makeUser(['role' => 'staff']);
        $product = $this->makeProduct(50000, ['is_active' => false]);

        $this->actingAs($staff)->from(route('admin.checkout.index'))->post(route('admin.checkout.store'), [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
            'discount_amount' => 0,
            'cash_received' => 50000,
        ])->assertRedirect(route('admin.checkout.index'))
            ->assertSessionHasErrors('items.0.product_id');
    }

    public function test_inactive_cashier_cannot_confirm_payment(): void
    {
        $inactiveStaff = $this->makeUser(['role' => 'staff', 'is_active' => false]);
        $product = $this->makeProduct(75000);
        $order = $this->makePendingOrder($inactiveStaff, $product);

        try {
            app(CashPaymentService::class)->confirm($order, $inactiveStaff, 75000);
            $this->fail('Inactive cashier should not confirm payment.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('cash_received', $exception->errors());
        }

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_invalid_payment_does_not_change_existing_pending_order(): void
    {
        $staff = $this->makeUser(['role' => 'staff']);
        $order = $this->makePendingOrder($staff, $this->makeProduct(75000));

        try {
            app(CashPaymentService::class)->confirm($order, $staff, 10000);
            $this->fail('Insufficient payment should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('cash_received', $exception->errors());
        }

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
        $this->assertNull($order->fresh()->completed_at);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_failed_payment_cannot_complete_an_order(): void
    {
        $staff = $this->makeUser(['role' => 'staff']);
        $order = $this->makePendingOrder($staff, $this->makeProduct(75000));
        $order->payments()->create([
            'method' => PaymentMethod::Cash,
            'status' => PaymentStatus::Failed,
            'amount' => 75000,
        ]);

        try {
            $order->status = OrderStatus::Completed;
            $order->completed_at = now();
            $order->save();
            $this->fail('An order must not complete without a successful payment.');
        } catch (\DomainException $exception) {
            $this->assertStringContainsString('confirmed payments', $exception->getMessage());
        }

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_partial_and_full_refunds_update_payment_order_and_reports_once(): void
    {
        $staff = $this->makeUser(['role' => 'staff']);
        $order = $this->makePendingOrder($staff, $this->makeProduct(100000));
        $payment = app(CashPaymentService::class)->confirm($order, $staff, 100000);
        $refunds = app(PaymentRefundService::class);

        $partiallyRefunded = $refunds->refund($payment, 30000);
        $this->assertSame(OrderStatus::Completed, $partiallyRefunded->status);
        $this->assertSame('30000.00', $partiallyRefunded->refunded_amount);
        $this->assertSame(PaymentStatus::Paid, $partiallyRefunded->payments->first()->status);

        $fullyRefunded = $refunds->refund($partiallyRefunded->payments->first(), 70000);
        $this->assertSame(OrderStatus::Refunded, $fullyRefunded->status);
        $this->assertSame('100000.00', $fullyRefunded->refunded_amount);
        $this->assertSame(PaymentStatus::Refunded, $fullyRefunded->payments->first()->status);

        $report = app(SalesReportService::class)->summary(
            ReportPeriod::fromDates(now()->toDateString(), now()->toDateString()),
        );
        $this->assertSame(100000.0, $report['gross_sales']);
        $this->assertSame(100000.0, $report['refunds']);
        $this->assertSame(0.0, $report['net_sales']);
    }
}
