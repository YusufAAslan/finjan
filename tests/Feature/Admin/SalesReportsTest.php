<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Reports\ReportPeriod;
use App\Reports\SalesReportService;
use Carbon\CarbonImmutable;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\AuditTestCase;

class SalesReportsTest extends AuditTestCase
{
    public function test_only_admin_can_access_reports_page_data_and_export(): void
    {
        $dates = ['start_date' => '2026-08-01', 'end_date' => '2026-08-30'];
        $admin = $this->makeUser(['role' => 'admin']);
        $staff = $this->makeUser(['role' => 'staff']);
        $member = $this->makeUser(['role' => 'member']);

        $this->get(route('admin.reports.index', $dates))->assertRedirect(route('login'));
        $this->getJson(route('admin.reports.data', $dates))->assertUnauthorized();
        $this->getJson(route('admin.reports.export', $dates))->assertUnauthorized();

        foreach ([$staff, $member] as $user) {
            $this->actingAs($user)->get(route('admin.reports.index', $dates))->assertForbidden();
            $this->actingAs($user)->getJson(route('admin.reports.data', $dates))->assertForbidden();
            $this->actingAs($user)->getJson(route('admin.reports.export', $dates))->assertForbidden();
        }

        $this->actingAs($admin)->get(route('admin.reports.index', $dates))->assertOk();
        $this->actingAs($admin)->getJson(route('admin.reports.data', $dates))->assertOk();
        $this->actingAs($admin)->get(route('admin.reports.export', $dates + ['report' => 'employee']))->assertOk();
    }

    public function test_selected_report_type_is_preserved_instead_of_falling_back_to_employee(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $dates = ['start_date' => '2026-08-01', 'end_date' => '2026-08-30'];

        $this->actingAs($admin)
            ->get(route('admin.reports.index', $dates + ['report' => 'products']))
            ->assertOk()
            ->assertSee('value="products" selected', false)
            ->assertDontSee('value="employee" selected', false);

        $this->actingAs($admin)
            ->get(route('admin.reports.index', $dates + ['report' => 'categories']))
            ->assertOk()
            ->assertSee('value="categories" selected', false);

        $this->actingAs($admin)
            ->withSession(['locale' => 'ar'])
            ->get(route('admin.reports.index', $dates + ['report' => 'products']))
            ->assertOk()
            ->assertSee('value="products" selected', false)
            ->assertSee('أفضل المنتجات', false);
    }

    public function test_date_range_validation_rejects_invalid_reversed_and_excessive_ranges(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);

        $this->actingAs($admin)->getJson(route('admin.reports.data', [
            'start_date' => 'not-a-date',
            'end_date' => '2026-08-30',
        ]))->assertUnprocessable()->assertJsonValidationErrors('start_date');

        $this->actingAs($admin)->getJson(route('admin.reports.data', [
            'start_date' => '2026-08-30',
            'end_date' => '2026-08-01',
        ]))->assertUnprocessable()->assertJsonValidationErrors('end_date');

        $this->actingAs($admin)->getJson(route('admin.reports.data', [
            'start_date' => '2020-01-01',
            'end_date' => '2026-08-30',
        ]))->assertUnprocessable()->assertJsonValidationErrors('end_date');
    }

    public function test_date_filter_includes_both_boundaries_and_excludes_outside_orders(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $staff = $this->makeUser(['role' => 'staff']);

        $this->makeOrder($staff, completedAt: '2026-08-01 00:00:00', subtotal: 10);
        $this->makeOrder($staff, completedAt: '2026-08-30 23:59:59', subtotal: 20);
        $this->makeOrder($staff, completedAt: '2026-07-31 23:59:59', subtotal: 40);
        $this->makeOrder($staff, completedAt: '2026-08-31 00:00:00', subtotal: 80);

        $response = $this->actingAs($admin)->getJson(route('admin.reports.data', [
            'start_date' => '2026-08-01',
            'end_date' => '2026-08-30',
        ]))->assertOk();

        $response->assertJsonPath('data.summary.total_orders', 2)
            ->assertJsonPath('data.summary.gross_sales', 30);
    }

    public function test_same_start_and_end_date_filters_one_complete_application_day(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $staff = $this->makeUser(['role' => 'staff']);
        $this->makeOrder($staff, completedAt: '2026-08-15 18:30:00', subtotal: 75);
        $this->makeOrder($staff, completedAt: '2026-08-16 00:00:00', subtotal: 25);

        $this->actingAs($admin)->getJson(route('admin.reports.data', [
            'start_date' => '2026-08-15',
            'end_date' => '2026-08-15',
        ]))->assertOk()
            ->assertJsonPath('data.summary.total_orders', 1)
            ->assertJsonPath('data.summary.net_sales', 75);
    }

    public function test_reports_page_is_localized_for_english_ltr_and_arabic_rtl(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $dates = ['start_date' => '2026-08-01', 'end_date' => '2026-08-30'];

        $this->withSession(['locale' => 'en'])
            ->actingAs($admin)
            ->get(route('admin.reports.index', $dates))
            ->assertOk()
            ->assertSee('dir="ltr"', false)
            ->assertSee('Sales Reports');

        $this->withSession(['locale' => 'ar'])
            ->actingAs($admin)
            ->get(route('admin.reports.index', $dates))
            ->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('تقارير المبيعات');
    }

    public function test_report_aggregations_use_financial_rules_employee_owner_and_statuses(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $ahmed = $this->makeUser(['role' => 'staff', 'name' => 'Ahmed']);
        $sara = $this->makeUser(['role' => 'staff', 'name' => 'Sara']);

        $coffee = $this->makeCategory(['name_en' => 'Coffee', 'name_ar' => 'قهوة']);
        $food = $this->makeCategory(['name_en' => 'Food', 'name_ar' => 'طعام']);
        $latte = Product::create([
            'category_id' => $coffee->id, 'name_en' => 'Latte', 'name_ar' => 'لاتيه',
            'price' => 50, 'is_active' => true,
        ]);
        $cake = Product::create([
            'category_id' => $food->id, 'name_en' => 'Cake', 'name_ar' => 'كيك',
            'price' => 100, 'is_active' => true,
        ]);

        $first = $this->makeOrder($ahmed, subtotal: 100, discount: 10);
        $second = $this->makeOrder($ahmed, subtotal: 50, refund: 20);
        $third = $this->makeOrder($sara, subtotal: 200, discount: 20);
        $this->makeOrder($ahmed, status: OrderStatus::Cancelled, subtotal: 500);
        $this->makeOrder($ahmed, status: OrderStatus::Pending, subtotal: 600);

        $this->makeItem($first, $latte, 2, 50);
        $this->makeItem($second, $latte, 1, 50);
        $this->makeItem($third, $cake, 2, 100);

        $data = $this->actingAs($admin)->getJson(route('admin.reports.data', [
            'start_date' => '2026-08-01',
            'end_date' => '2026-08-30',
        ]))->assertOk()->json('data');

        $this->assertSame(3, $data['summary']['total_orders']);
        $this->assertSame(350, $data['summary']['gross_sales']);
        $this->assertSame(30, $data['summary']['discounts']);
        $this->assertSame(20, $data['summary']['refunds']);
        $this->assertSame(300, $data['summary']['net_sales']);
        $this->assertSame(100, $data['summary']['average_order_value']);

        $this->assertSame('Sara', $data['employee_sales'][0]['employee_name']);
        $this->assertSame(180, $data['employee_sales'][0]['net_sales']);
        $this->assertSame('Ahmed', $data['employee_sales'][1]['employee_name']);
        $this->assertSame(2, $data['employee_sales'][1]['orders']);
        $this->assertSame(150, $data['employee_sales'][1]['gross_sales']);
        $this->assertSame(10, $data['employee_sales'][1]['discounts']);
        $this->assertSame(20, $data['employee_sales'][1]['refunds']);
        $this->assertSame(120, $data['employee_sales'][1]['net_sales']);
        $this->assertSame(60, $data['employee_sales'][1]['average_order_value']);

        $this->assertSame('Cake', $data['top_products'][0]['product_name']);
        $this->assertSame(2, $data['top_products'][0]['quantity']);
        $this->assertSame(180, $data['top_products'][0]['revenue']);
        $this->assertSame(120, $data['top_products'][1]['revenue']);
        $this->assertSame('Food', $data['sales_by_category'][0]['category_name']);
        $this->assertSame(180, $data['sales_by_category'][0]['revenue']);
        $this->assertSame('cash', $data['payment_methods'][0]['payment_method']);
        $this->assertSame(300, $data['payment_methods'][0]['amount']);
        $this->assertSame(5, $data['order_statistics']['total']);
        $this->assertSame(3, $data['order_statistics']['completed']);
        $this->assertSame(1, $data['order_statistics']['cancelled']);
        $this->assertSame(1, $data['order_statistics']['pending']);

        $quantitySorted = $this->actingAs($admin)->getJson(route('admin.reports.data', [
            'start_date' => '2026-08-01',
            'end_date' => '2026-08-30',
            'product_sort' => 'quantity',
        ]))->assertOk()->json('data.top_products');
        $this->assertSame('Latte', $quantitySorted[0]['product_name']);
        $this->assertSame(3, $quantitySorted[0]['quantity']);
    }

    public function test_refunded_orders_reduce_net_sales_and_are_reported_by_status(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $staff = $this->makeUser(['role' => 'staff']);
        $category = $this->makeCategory();
        $product = Product::create([
            'category_id' => $category->id,
            'name_en' => 'Refunded Coffee',
            'name_ar' => 'قهوة مستردة',
            'price' => 100,
            'is_active' => true,
        ]);
        $order = $this->makeOrder(
            $staff,
            status: OrderStatus::Refunded,
            subtotal: 100,
            refund: 100,
        );
        $this->makeItem($order, $product, 1, 100);

        $data = $this->actingAs($admin)->getJson(route('admin.reports.data', [
            'start_date' => '2026-08-01',
            'end_date' => '2026-08-30',
        ]))->assertOk()->json('data');

        $this->assertSame(100, $data['summary']['gross_sales']);
        $this->assertSame(100, $data['summary']['refunds']);
        $this->assertSame(0, $data['summary']['net_sales']);
        $this->assertSame(1, $data['order_statistics']['refunded']);
        $this->assertSame([], $data['top_products']);
        $this->assertSame([], $data['sales_by_category']);
    }

    public function test_sales_trend_adapts_grouping_to_range_length(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $staff = $this->makeUser(['role' => 'staff']);
        $this->makeOrder($staff, completedAt: '2026-01-05 10:00:00', subtotal: 40);
        $this->makeOrder($staff, completedAt: '2026-01-05 14:00:00', subtotal: 60);

        $daily = $this->actingAs($admin)->getJson(route('admin.reports.data', [
            'start_date' => '2026-01-01', 'end_date' => '2026-01-31',
        ]))->assertOk()->json('data');
        $this->assertSame('day', $daily['period']['grouping']);
        $this->assertSame(100, $daily['sales_over_time'][0]['sales']);
        $this->assertSame(2, $daily['sales_over_time'][0]['orders']);

        $monthly = $this->actingAs($admin)->getJson(route('admin.reports.data', [
            'start_date' => '2026-01-01', 'end_date' => '2026-12-31',
        ]))->assertOk()->json('data');
        $this->assertSame('month', $monthly['period']['grouping']);
    }

    public function test_employee_excel_export_is_valid_filtered_and_localized(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $staff = $this->makeUser(['role' => 'staff', 'name' => '=2+2']);
        $this->makeOrder($staff, completedAt: '2026-08-10 12:00:00', subtotal: 100, discount: 10);
        $this->makeOrder($staff, completedAt: '2026-07-10 12:00:00', subtotal: 999);

        $response = $this->actingAs($admin)->get(route('admin.reports.export', [
            'start_date' => '2026-08-01',
            'end_date' => '2026-08-30',
            'report' => 'employee',
        ]))->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->assertDownload('employee-sales-2026-08-01-to-2026-08-30.xlsx');

        $content = $response->streamedContent();
        $this->assertStringStartsWith('PK', $content);
        $sheet = $this->loadSpreadsheet($content)->getActiveSheet();
        $this->assertSame('Employee', $sheet->getCell('A1')->getValue());
        $this->assertSame('Selling Dates', $sheet->getCell('B1')->getValue());
        $this->assertSame('Products Sold', $sheet->getCell('I1')->getValue());
        $this->assertSame('=2+2', $sheet->getCell('A2')->getValue());
        $this->assertSame('s', $sheet->getCell('A2')->getDataType());
        $this->assertSame('2026-08-10', $sheet->getCell('B2')->getValue());
        $this->assertSame(100.0, $sheet->getCell('D2')->getValue());
        $this->assertSame(90.0, $sheet->getCell('G2')->getValue());
        $this->assertFalse($sheet->getRightToLeft());
    }

    public function test_employee_excel_export_lists_products_sold_per_employee(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $staff = $this->makeUser(['role' => 'staff', 'name' => 'Ahmed']);
        $coffee = $this->makeCategory(['name_en' => 'Coffee', 'name_ar' => 'قهوة']);
        $latte = Product::create([
            'category_id' => $coffee->id, 'name_en' => 'Latte', 'name_ar' => 'لاتيه',
            'price' => 50, 'is_active' => true,
        ]);
        $cake = Product::create([
            'category_id' => $coffee->id, 'name_en' => 'Cake', 'name_ar' => 'كيك',
            'price' => 100, 'is_active' => true,
        ]);
        $order = $this->makeOrder($staff, subtotal: 150);
        $this->makeItem($order, $latte, 1, 50);
        $this->makeItem($order, $cake, 1, 100);

        $response = $this->actingAs($admin)->get(route('admin.reports.export', [
            'start_date' => '2026-08-01',
            'end_date' => '2026-08-30',
            'report' => 'employee',
        ]))->assertOk();

        $sheet = $this->loadSpreadsheet($response->streamedContent())->getActiveSheet();
        $productsSold = $sheet->getCell('I2')->getValue();
        $this->assertStringContainsString('Latte (1)', $productsSold);
        $this->assertStringContainsString('Cake (1)', $productsSold);
        $this->assertSame('2026-08-15', $sheet->getCell('B2')->getValue());
    }

    public function test_arabic_excel_export_preserves_text_headers_and_rtl(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $staff = $this->makeUser(['role' => 'staff', 'name' => 'أحمد']);
        $this->makeOrder($staff, subtotal: 100);

        $response = $this->withSession(['locale' => 'ar'])
            ->actingAs($admin)
            ->get(route('admin.reports.export', [
                'start_date' => '2026-08-01',
                'end_date' => '2026-08-30',
                'report' => 'employee',
            ]))
            ->assertOk();

        $sheet = $this->loadSpreadsheet($response->streamedContent())->getActiveSheet();
        $this->assertSame('الموظف', $sheet->getCell('A1')->getValue());
        $this->assertSame('تواريخ البيع', $sheet->getCell('B1')->getValue());
        $this->assertSame('المنتجات المباعة', $sheet->getCell('I1')->getValue());
        $this->assertSame('أحمد', $sheet->getCell('A2')->getValue());
        $this->assertTrue($sheet->getRightToLeft());
    }

    public function test_summary_products_categories_and_payment_method_exports_are_valid(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $staff = $this->makeUser(['role' => 'staff', 'name' => 'Ahmed']);
        $coffee = $this->makeCategory(['name_en' => 'Coffee', 'name_ar' => 'قهوة']);
        $latte = Product::create([
            'category_id' => $coffee->id, 'name_en' => 'Latte', 'name_ar' => 'لاتيه',
            'price' => 100, 'is_active' => true,
        ]);
        $order = $this->makeOrder($staff, subtotal: 100);
        $this->makeItem($order, $latte, 1, 100);

        $dates = ['start_date' => '2026-08-01', 'end_date' => '2026-08-30'];

        $summary = $this->loadSpreadsheet($this->actingAs($admin)->get(route('admin.reports.export', $dates + [
            'report' => 'summary',
        ]))->assertOk()->streamedContent())->getActiveSheet();
        $this->assertSame('Gross Sales', $summary->getCell('A1')->getValue());
        $this->assertSame(100.0, $summary->getCell('A2')->getValue());
        $this->assertSame(100.0, $summary->getCell('B2')->getValue());

        $products = $this->loadSpreadsheet($this->actingAs($admin)->get(route('admin.reports.export', $dates + [
            'report' => 'products',
        ]))->assertOk()->streamedContent())->getActiveSheet();
        $this->assertSame('Latte', $products->getCell('A2')->getValue());
        $this->assertSame(100.0, $products->getCell('C2')->getValue());

        $categories = $this->loadSpreadsheet($this->actingAs($admin)->get(route('admin.reports.export', $dates + [
            'report' => 'categories',
        ]))->assertOk()->streamedContent())->getActiveSheet();
        $this->assertSame('Coffee', $categories->getCell('A2')->getValue());
        $this->assertSame(100.0, $categories->getCell('C2')->getValue());

        $methods = $this->loadSpreadsheet($this->actingAs($admin)->get(route('admin.reports.export', $dates + [
            'report' => 'payment_methods',
        ]))->assertOk()->streamedContent())->getActiveSheet();
        $this->assertSame('Cash', $methods->getCell('A2')->getValue());
        $this->assertSame(100.0, $methods->getCell('C2')->getValue());
    }

    public function test_export_totals_match_dashboard_summary(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $staff = $this->makeUser(['role' => 'staff']);
        $this->makeOrder($staff, subtotal: 100, discount: 10, refund: 20);

        $period = ReportPeriod::fromDates('2026-08-01', '2026-08-30');
        $summary = app(SalesReportService::class)->summary($period);

        $sheet = $this->loadSpreadsheet($this->actingAs($admin)->get(route('admin.reports.export', [
            'start_date' => '2026-08-01',
            'end_date' => '2026-08-30',
            'report' => 'summary',
        ]))->assertOk()->streamedContent())->getActiveSheet();

        $this->assertSame($summary['gross_sales'], $sheet->getCell('A2')->getValue());
        $this->assertSame($summary['net_sales'], $sheet->getCell('B2')->getValue());
        $this->assertSame($summary['refunds'], $sheet->getCell('F2')->getValue());
    }

    private function makeOrder(
        User $employee,
        string $completedAt = '2026-08-15 12:00:00',
        OrderStatus $status = OrderStatus::Completed,
        float $subtotal = 100,
        float $discount = 0,
        float $refund = 0,
    ): Order {
        $date = CarbonImmutable::parse($completedAt, config('app.timezone'))->utc();
        $isFinal = in_array($status, [OrderStatus::Completed, OrderStatus::Refunded], true);

        $order = Order::create([
            'employee_id' => $employee->id,
            'status' => OrderStatus::Pending,
            'subtotal' => $subtotal,
            'discount_amount' => $discount,
            'refunded_amount' => $refund,
            'total_amount' => $subtotal - $discount,
            'completed_at' => null,
        ]);

        if ($isFinal) {
            Payment::create([
                'order_id' => $order->id,
                'method' => PaymentMethod::Cash,
                'status' => $refund >= $subtotal - $discount
                    ? PaymentStatus::Refunded
                    : PaymentStatus::Paid,
                'amount' => $subtotal - $discount,
                'refunded_amount' => $refund,
                'paid_at' => $date,
            ]);
            $order->status = $status;
            $order->completed_at = $date;
            $order->save();
        } elseif ($status === OrderStatus::Cancelled) {
            $order->status = OrderStatus::Cancelled;
            $order->save();
        }

        $order->forceFill(['created_at' => $date, 'updated_at' => $date])->saveQuietly();

        return $order;
    }

    private function makeItem(Order $order, Product $product, int $quantity, float $unitPrice): OrderItem
    {
        return OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'category_id' => $product->category_id,
            'product_name_en' => $product->name_en,
            'product_name_ar' => $product->name_ar,
            'category_name_en' => $product->category->name_en,
            'category_name_ar' => $product->category->name_ar,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'line_total' => $quantity * $unitPrice,
        ]);
    }

    private function loadSpreadsheet(string $content): Spreadsheet
    {
        $path = tempnam(sys_get_temp_dir(), 'fingan-report-');
        file_put_contents($path, $content);

        try {
            return IOFactory::load($path);
        } finally {
            @unlink($path);
        }
    }
}
