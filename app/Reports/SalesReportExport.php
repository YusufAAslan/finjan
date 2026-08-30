<?php

namespace App\Reports;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

final class SalesReportExport
{
    public function __construct(private readonly SalesReportService $reports) {}

    public function build(ReportPeriod $period, string $report, string $productSort = 'revenue'): Spreadsheet
    {
        [$headers, $rows, $numericColumns, $currencyColumns, $textColumns, $percentageColumns, $wrapColumns] = $this->data(
            $period,
            $report,
            $productSort,
        );

        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()
            ->setCreator(config('app.name'))
            ->setTitle(__('reports.export.document_title'))
            ->setSubject(__('reports.title'));

        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(mb_substr(__("reports.export.sheets.$report"), 0, 31));
        $sheet->setRightToLeft(app()->getLocale() === 'ar');
        $sheet->fromArray($headers, null, 'A1');
        foreach ($rows as $rowIndex => $row) {
            foreach ($row as $columnIndex => $value) {
                $column = $columnIndex + 1;
                $dataType = in_array($column, $textColumns, true)
                    ? DataType::TYPE_STRING
                    : DataType::TYPE_NUMERIC;
                $sheet->setCellValueExplicit(
                    $this->columnLetter($column).($rowIndex + 2),
                    $value,
                    $dataType,
                );
            }
        }

        $lastColumn = $sheet->getHighestColumn();
        $lastDataRow = max(1, count($rows) + 1);
        $this->format(
            $sheet,
            $lastColumn,
            $lastDataRow,
            $numericColumns,
            $currencyColumns,
            $percentageColumns,
            $wrapColumns,
        );

        return $spreadsheet;
    }

    public function filename(ReportPeriod $period, string $report): string
    {
        $slug = str_replace('_', '-', $report);

        return "{$slug}-sales-{$period->startDate()}-to-{$period->endDate()}.xlsx";
    }

    private function data(ReportPeriod $period, string $report, string $productSort): array
    {
        return match ($report) {
            'products' => $this->productData($period, $productSort),
            'categories' => $this->categoryData($period),
            'payment_methods' => $this->paymentData($period),
            'summary' => $this->summaryData($period),
            default => $this->employeeData($period),
        };
    }

    private function employeeData(ReportPeriod $period): array
    {
        $rows = array_map(fn (array $row): array => [
            $row['employee_name'],
            $row['selling_dates'],
            $row['orders'],
            $row['gross_sales'],
            $row['discounts'],
            $row['refunds'],
            $row['net_sales'],
            $row['average_order_value'],
            $row['products_sold'],
        ], $this->reports->employeeExportRows($period));

        return [
            [
                __('reports.employee_sales.employee'),
                __('reports.employee_sales.selling_dates'),
                __('reports.employee_sales.orders'),
                __('reports.employee_sales.gross_sales'),
                __('reports.employee_sales.discounts'),
                __('reports.employee_sales.refunds'),
                __('reports.employee_sales.net_sales'),
                __('reports.employee_sales.average_order'),
                __('reports.employee_sales.products_sold'),
            ],
            $rows,
            [3],
            [4, 5, 6, 7, 8],
            [1, 2, 9],
            [],
            [2, 9],
        ];
    }

    private function productData(ReportPeriod $period, string $productSort): array
    {
        $rows = array_map(fn (array $row): array => [
            $row['product_name'],
            $row['quantity'],
            $row['revenue'],
            $row['percentage'] / 100,
        ], $this->reports->topProducts($period, $productSort));

        return [[
            __('reports.top_products.product'),
            __('reports.top_products.quantity'),
            __('reports.top_products.revenue'),
            __('reports.common.percentage'),
        ], $rows, [2], [3], [1], [4], []];
    }

    private function categoryData(ReportPeriod $period): array
    {
        $rows = array_map(fn (array $row): array => [
            $row['category_name'],
            $row['quantity'],
            $row['revenue'],
            $row['percentage'] / 100,
        ], $this->reports->salesByCategory($period));

        return [[
            __('reports.sales_by_category.category'),
            __('reports.sales_by_category.quantity'),
            __('reports.sales_by_category.revenue'),
            __('reports.common.percentage'),
        ], $rows, [2], [3], [1], [4], []];
    }

    private function paymentData(ReportPeriod $period): array
    {
        $rows = array_map(fn (array $row): array => [
            $row['label'],
            $row['transactions'],
            $row['amount'],
            $row['percentage'] / 100,
        ], $this->reports->paymentMethods($period));

        return [[
            __('reports.payment_methods.method'),
            __('reports.payment_methods.transactions'),
            __('reports.payment_methods.amount'),
            __('reports.common.percentage'),
        ], $rows, [2], [3], [1], [4], []];
    }

    private function summaryData(ReportPeriod $period): array
    {
        $summary = $this->reports->summary($period);
        $headers = [
            __('reports.summary.gross_sales'),
            __('reports.summary.net_sales'),
            __('reports.summary.total_orders'),
            __('reports.summary.average_order'),
            __('reports.summary.discounts'),
            __('reports.summary.refunds'),
        ];
        $rows = [[
            $summary['gross_sales'],
            $summary['net_sales'],
            $summary['total_orders'],
            $summary['average_order_value'],
            $summary['discounts'],
            $summary['refunds'],
        ]];

        return [$headers, $rows, [3], [1, 2, 4, 5, 6], [], [], []];
    }

    private function format(
        Worksheet $sheet,
        string $lastColumn,
        int $lastDataRow,
        array $numericColumns,
        array $currencyColumns,
        array $percentageColumns,
        array $wrapColumns = [],
    ): void {
        $sheet->freezePane('A2');
        $sheet->setAutoFilter("A1:{$lastColumn}{$lastDataRow}");
        $sheet->getRowDimension(1)->setRowHeight(28);
        $sheet->getStyle("A1:{$lastColumn}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A8A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $sheet->getStyle("A1:{$lastColumn}{$lastDataRow}")
            ->getBorders()
            ->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)
            ->getColor()
            ->setRGB('D8DEED');

        foreach (range('A', $lastColumn) as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        foreach ($numericColumns as $column) {
            $letter = $this->columnLetter($column);
            $sheet->getStyle("{$letter}2:{$letter}{$lastDataRow}")
                ->getNumberFormat()
                ->setFormatCode('#,##0');
        }

        foreach ($currencyColumns as $column) {
            $letter = $this->columnLetter($column);
            $sheet->getStyle("{$letter}2:{$letter}{$lastDataRow}")
                ->getNumberFormat()
                ->setFormatCode('#,##0.00 "'.config('business.currency', 'SYP').'"');
        }

        foreach ($percentageColumns as $column) {
            $letter = $this->columnLetter($column);
            $sheet->getStyle("{$letter}2:{$letter}{$lastDataRow}")
                ->getNumberFormat()
                ->setFormatCode('0.00%');
        }

        foreach ($wrapColumns as $column) {
            $letter = $this->columnLetter($column);
            $sheet->getStyle("{$letter}2:{$letter}{$lastDataRow}")
                ->getAlignment()
                ->setWrapText(true);
            $sheet->getColumnDimension($letter)->setWidth(42);
        }
    }

    private function columnLetter(int $column): string
    {
        return chr(64 + $column);
    }
}
