<?php

namespace Tests\Feature\Admin;

use App\Reports\ReportPeriod;
use App\Reports\SalesReportExport;
use App\Reports\SalesReportService;
use Database\Seeders\SalesTestSeeder;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\AuditTestCase;

class SalesTestSeederTest extends AuditTestCase
{
    public function test_sales_test_seeder_is_repeatable_and_matches_documented_report_totals(): void
    {
        $this->seed(SalesTestSeeder::class);
        $this->seed(SalesTestSeeder::class);

        $report = app(SalesReportService::class)->dashboard(
            ReportPeriod::fromDates(now()->subDays(31)->toDateString(), now()->toDateString()),
        );

        $this->assertSame(2300000.0, $report['summary']['gross_sales']);
        $this->assertSame(20000.0, $report['summary']['discounts']);
        $this->assertSame(200000.0, $report['summary']['refunds']);
        $this->assertSame(2080000.0, $report['summary']['net_sales']);
        $this->assertSame(6, $report['summary']['total_orders']);

        $employees = collect($report['employee_sales'])->keyBy('employee_name');
        $this->assertSame(580000.0, $employees['Employee A']['net_sales']);
        $this->assertSame(500000.0, $employees['Employee B']['net_sales']);
        $this->assertSame(1000000.0, $employees['Employee C']['net_sales']);

        $this->assertCount(1, $report['payment_methods']);
        $this->assertSame('cash', $report['payment_methods'][0]['payment_method']);
        $this->assertSame(2080000.0, $report['payment_methods'][0]['amount']);
        $this->assertDatabaseCount('orders', 8);
        $this->assertDatabaseCount('payments', 8);

        $worksheet = app(SalesReportExport::class)
            ->build(
                ReportPeriod::fromDates(now()->subDays(31)->toDateString(), now()->toDateString()),
                'employee',
            )
            ->getActiveSheet();
        $employeeARow = collect($worksheet->toArray(null, true, false, false))
            ->first(fn (array $row): bool => $row[0] === 'Employee A');
        $this->assertNotNull($employeeARow);
        $this->assertSame(580000.0, $employeeARow[6]);
    }

    public function test_sales_test_seeder_cannot_run_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->expectException(HttpException::class);

        app(SalesTestSeeder::class)->run();
    }
}
