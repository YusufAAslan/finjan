<?php

namespace App\Reports;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Sales\SalesAmounts;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class SalesReportService
{
    public function dashboard(ReportPeriod $period, string $productSort = 'revenue'): array
    {
        $summary = $this->summary($period);

        return [
            'period' => [
                'start_date' => $period->startDate(),
                'end_date' => $period->endDate(),
                'grouping' => $this->grouping($period),
            ],
            'currency' => config('business.currency', 'SYP'),
            'summary' => $summary,
            'order_statistics' => $this->orderStatistics($period, $summary),
            'employee_sales' => $this->employeeSales($period),
            'sales_over_time' => $this->salesOverTime($period),
            'top_products' => $this->topProducts($period, $productSort, (float) $summary['net_sales']),
            'sales_by_category' => $this->salesByCategory($period, (float) $summary['net_sales']),
            'payment_methods' => $this->paymentMethods($period, (float) $summary['net_sales']),
        ];
    }

    public function summary(ReportPeriod $period): array
    {
        $row = $this->salesOrders($period)
            ->selectRaw('COUNT(*) AS total_orders')
            ->selectRaw('COALESCE(SUM(subtotal), 0) AS gross_sales')
            ->selectRaw('COALESCE(SUM(discount_amount), 0) AS discounts')
            ->selectRaw('COALESCE(SUM(refunded_amount), 0) AS refunds')
            ->selectRaw('COALESCE(SUM('.SalesAmounts::orderNetSql().'), 0) AS net_sales')
            ->first();

        $orders = (int) $row->total_orders;
        $net = (float) $row->net_sales;

        return [
            'gross_sales' => (float) $row->gross_sales,
            'net_sales' => $net,
            'total_orders' => $orders,
            'average_order_value' => $orders > 0 ? round($net / $orders, 2) : 0.0,
            'discounts' => (float) $row->discounts,
            'refunds' => (float) $row->refunds,
        ];
    }

    public function employeeSales(ReportPeriod $period): array
    {
        return $this->salesOrders($period)
            ->join('users', 'users.id', '=', 'orders.employee_id')
            ->groupBy('users.id', 'users.name')
            ->select(['users.id AS employee_id', 'users.name AS employee_name'])
            ->selectRaw('COUNT(*) AS orders')
            ->selectRaw('COALESCE(SUM(orders.subtotal), 0) AS gross_sales')
            ->selectRaw('COALESCE(SUM(orders.discount_amount), 0) AS discounts')
            ->selectRaw('COALESCE(SUM(orders.refunded_amount), 0) AS refunds')
            ->selectRaw('COALESCE(SUM('.SalesAmounts::orderNetSql('orders.total_amount', 'orders.refunded_amount').'), 0) AS net_sales')
            ->orderByDesc('net_sales')
            ->orderBy('users.name')
            ->get()
            ->map(fn (object $row): array => [
                'employee_id' => (int) $row->employee_id,
                'employee_name' => $row->employee_name,
                'orders' => (int) $row->orders,
                'gross_sales' => (float) $row->gross_sales,
                'discounts' => (float) $row->discounts,
                'refunds' => (float) $row->refunds,
                'net_sales' => (float) $row->net_sales,
                'average_order_value' => round((float) $row->net_sales / (int) $row->orders, 2),
            ])
            ->all();
    }

    /**
     * @return array<int, string> employee_id => localized "Product (qty), …" list
     */
    public function employeeProductsSold(ReportPeriod $period): array
    {
        $nameColumn = app()->getLocale() === 'ar' ? 'product_name_ar' : 'product_name_en';
        $quantitySql = 'SUM(CASE WHEN '.SalesAmounts::orderHasNetRemainingSql().' THEN order_items.quantity ELSE 0 END)';

        $rows = $this->salesItems($period)
            ->join('users', 'users.id', '=', 'orders.employee_id')
            ->groupBy('users.id', 'order_items.product_id', "order_items.$nameColumn")
            ->selectRaw('users.id AS employee_id')
            ->selectRaw("order_items.$nameColumn AS product_name")
            ->selectRaw("$quantitySql AS quantity")
            ->havingRaw("$quantitySql > 0")
            ->orderBy('users.id')
            ->orderByDesc('quantity')
            ->orderBy('product_name')
            ->get();

        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(int) $row->employee_id][] = __('reports.employee_sales.product_quantity', [
                'product' => $row->product_name,
                'quantity' => (int) $row->quantity,
            ]);
        }

        return array_map(
            fn (array $items): string => implode(', ', $items),
            $grouped,
        );
    }

    /**
     * @return array<int, string> employee_id => comma-separated Y-m-d sale dates
     */
    public function employeeSellingDates(ReportPeriod $period): array
    {
        $dateExpression = $this->localizedDateExpression('orders.completed_at');

        $rows = $this->salesOrders($period)
            ->join('users', 'users.id', '=', 'orders.employee_id')
            ->selectRaw('users.id AS employee_id')
            ->selectRaw("{$dateExpression} AS sale_date")
            ->groupBy('users.id', DB::raw($dateExpression))
            ->orderBy('users.id')
            ->orderBy('sale_date')
            ->get();

        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(int) $row->employee_id][] = $row->sale_date;
        }

        return array_map(
            fn (array $dates): string => implode(', ', $dates),
            $grouped,
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function employeeExportRows(ReportPeriod $period): array
    {
        $employeeSales = $this->employeeSales($period);
        $productsSold = $this->employeeProductsSold($period);
        $sellingDates = $this->employeeSellingDates($period);

        return array_map(fn (array $row): array => [
            'employee_name' => $row['employee_name'],
            'selling_dates' => $sellingDates[$row['employee_id']] ?? '',
            'orders' => $row['orders'],
            'gross_sales' => $row['gross_sales'],
            'discounts' => $row['discounts'],
            'refunds' => $row['refunds'],
            'net_sales' => $row['net_sales'],
            'average_order_value' => $row['average_order_value'],
            'products_sold' => $productsSold[$row['employee_id']] ?? '',
        ], $employeeSales);
    }

    public function salesOverTime(ReportPeriod $period): array
    {
        $grouping = $this->grouping($period);
        $expression = $this->dateGroupExpression($grouping);

        return $this->salesOrders($period)
            ->selectRaw("$expression AS period")
            ->selectRaw('COUNT(*) AS orders')
            ->selectRaw('COALESCE(SUM('.SalesAmounts::orderNetSql().'), 0) AS sales')
            ->groupByRaw($expression)
            ->orderBy('period')
            ->get()
            ->map(fn (object $row): array => [
                'period' => $row->period,
                'orders' => (int) $row->orders,
                'sales' => (float) $row->sales,
            ])
            ->all();
    }

    public function topProducts(
        ReportPeriod $period,
        string $sort = 'revenue',
        ?float $netSales = null,
    ): array {
        $netSales ??= (float) $this->summary($period)['net_sales'];
        $nameColumn = app()->getLocale() === 'ar' ? 'product_name_ar' : 'product_name_en';
        $revenueSql = SalesAmounts::itemNetRevenueSql();

        return $this->salesItems($period)
            ->groupBy('order_items.product_id', "order_items.$nameColumn")
            ->selectRaw('order_items.product_id AS product_id')
            ->selectRaw("order_items.$nameColumn AS product_name")
            ->selectRaw('SUM(CASE WHEN '.SalesAmounts::orderHasNetRemainingSql().' THEN order_items.quantity ELSE 0 END) AS quantity')
            ->selectRaw("SUM($revenueSql) AS revenue")
            ->havingRaw("SUM($revenueSql) > 0")
            ->orderByDesc($sort === 'quantity' ? 'quantity' : 'revenue')
            ->orderBy('product_name')
            ->limit(20)
            ->get()
            ->map(fn (object $row): array => [
                'product_id' => $row->product_id ? (int) $row->product_id : null,
                'product_name' => $row->product_name,
                'quantity' => (int) $row->quantity,
                'revenue' => (float) $row->revenue,
                'percentage' => $netSales > 0 ? round((float) $row->revenue / $netSales * 100, 2) : 0.0,
            ])
            ->all();
    }

    public function salesByCategory(ReportPeriod $period, ?float $netSales = null): array
    {
        $netSales ??= (float) $this->summary($period)['net_sales'];
        $nameColumn = app()->getLocale() === 'ar' ? 'category_name_ar' : 'category_name_en';
        $revenueSql = SalesAmounts::itemNetRevenueSql();

        return $this->salesItems($period)
            ->groupBy('order_items.category_id', "order_items.$nameColumn")
            ->selectRaw('order_items.category_id AS category_id')
            ->selectRaw("COALESCE(order_items.$nameColumn, ?) AS category_name", [__('reports.uncategorized')])
            ->selectRaw('SUM(CASE WHEN '.SalesAmounts::orderHasNetRemainingSql().' THEN order_items.quantity ELSE 0 END) AS quantity')
            ->selectRaw("SUM($revenueSql) AS revenue")
            ->havingRaw("SUM($revenueSql) > 0")
            ->orderByDesc('revenue')
            ->get()
            ->map(fn (object $row): array => [
                'category_id' => $row->category_id ? (int) $row->category_id : null,
                'category_name' => $row->category_name,
                'quantity' => (int) $row->quantity,
                'revenue' => (float) $row->revenue,
                'percentage' => $netSales > 0 ? round((float) $row->revenue / $netSales * 100, 2) : 0.0,
            ])
            ->all();
    }

    public function paymentMethods(ReportPeriod $period, ?float $netSales = null): array
    {
        $netSales ??= (float) $this->summary($period)['net_sales'];

        return DB::table('payments')
            ->join('orders', 'orders.id', '=', 'payments.order_id')
            ->whereIn('orders.status', OrderStatus::salesValues())
            ->whereIn('payments.status', PaymentStatus::successfulValues())
            ->where('orders.completed_at', '>=', $period->start)
            ->where('orders.completed_at', '<', $period->endExclusive)
            ->groupBy('payments.method')
            ->select('payments.method AS payment_method')
            ->selectRaw('COUNT(*) AS transactions')
            ->selectRaw('COALESCE(SUM('.SalesAmounts::paymentNetSql().'), 0) AS amount')
            ->orderByDesc('amount')
            ->get()
            ->map(fn (object $row): array => [
                'payment_method' => $row->payment_method,
                'label' => __("reports.payment_methods.{$row->payment_method}"),
                'transactions' => (int) $row->transactions,
                'amount' => (float) $row->amount,
                'percentage' => $netSales > 0 ? round((float) $row->amount / $netSales * 100, 2) : 0.0,
            ])
            ->all();
    }

    public function orderStatistics(ReportPeriod $period, ?array $summary = null): array
    {
        $nonSalesCounts = DB::table('orders')
            ->where('created_at', '>=', $period->start)
            ->where('created_at', '<', $period->endExclusive)
            // Every still-open status counts: online orders sit in confirmed / preparing / ready /
            // out_for_delivery before they are paid, and must not vanish from the totals.
            ->whereIn('status', [...OrderStatus::openValues(), OrderStatus::Cancelled->value])
            ->groupBy('status')
            ->selectRaw('status, COUNT(*) AS aggregate')
            ->pluck('aggregate', 'status');
        $salesCounts = $this->salesOrders($period)
            ->groupBy('status')
            ->selectRaw('status, COUNT(*) AS aggregate')
            ->pluck('aggregate', 'status');

        $summary ??= $this->summary($period);

        return [
            'total' => $nonSalesCounts->sum() + $salesCounts->sum(),
            'completed' => (int) $salesCounts->get(OrderStatus::Completed->value, 0),
            'cancelled' => (int) $nonSalesCounts->get(OrderStatus::Cancelled->value, 0),
            'refunded' => (int) $salesCounts->get(OrderStatus::Refunded->value, 0),
            // "Pending" in the report means every order that is open (not yet paid or cancelled).
            'pending' => (int) collect(OrderStatus::openValues())
                ->sum(fn (string $status) => (int) $nonSalesCounts->get($status, 0)),
            'average_order_value' => $summary['average_order_value'],
        ];
    }

    private function salesOrders(ReportPeriod $period): Builder
    {
        $query = DB::table('orders');
        Order::constrainReportableSales($query);

        return $query
            ->where('completed_at', '>=', $period->start)
            ->where('completed_at', '<', $period->endExclusive);
    }

    private function salesItems(ReportPeriod $period): Builder
    {
        $query = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id');
        Order::constrainReportableSales($query, 'orders');

        return $query
            ->where('orders.completed_at', '>=', $period->start)
            ->where('orders.completed_at', '<', $period->endExclusive);
    }

    private function grouping(ReportPeriod $period): string
    {
        return match (true) {
            $period->days() <= 62 => 'day',
            $period->days() <= 180 => 'week',
            default => 'month',
        };
    }

    private function localizedDateExpression(string $column): string
    {
        $timezone = config('app.timezone');

        return match (DB::getDriverName()) {
            'sqlite' => "strftime('%Y-%m-%d', {$column})",
            'pgsql' => "to_char(({$column} AT TIME ZONE 'UTC') AT TIME ZONE '{$timezone}', 'YYYY-MM-DD')",
            'sqlsrv' => "FORMAT({$column} AT TIME ZONE 'UTC' AT TIME ZONE '{$timezone}', 'yyyy-MM-dd')",
            default => "DATE(COALESCE(CONVERT_TZ({$column}, '+00:00', '".now($timezone)->format('P')."'), {$column}))",
        };
    }

    private function dateGroupExpression(string $grouping): string
    {
        return match (DB::getDriverName()) {
            'sqlite' => match ($grouping) {
                'day' => "strftime('%Y-%m-%d', completed_at)",
                'week' => "strftime('%Y-W%W', completed_at)",
                default => "strftime('%Y-%m', completed_at)",
            },
            'pgsql' => match ($grouping) {
                'day' => "to_char(completed_at, 'YYYY-MM-DD')",
                'week' => "to_char(completed_at, 'IYYY-\"W\"IW')",
                default => "to_char(completed_at, 'YYYY-MM')",
            },
            'sqlsrv' => match ($grouping) {
                'day' => "FORMAT(completed_at, 'yyyy-MM-dd')",
                'week' => "CONCAT(DATEPART(year, completed_at), '-W', RIGHT('0' + CAST(DATEPART(iso_week, completed_at) AS varchar(2)), 2))",
                default => "FORMAT(completed_at, 'yyyy-MM')",
            },
            default => match ($grouping) {
                'day' => "DATE_FORMAT(completed_at, '%Y-%m-%d')",
                'week' => "DATE_FORMAT(completed_at, '%x-W%v')",
                default => "DATE_FORMAT(completed_at, '%Y-%m')",
            },
        };
    }
}
