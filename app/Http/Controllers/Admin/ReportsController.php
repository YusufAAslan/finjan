<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SalesReportRequest;
use App\Reports\SalesReportExport;
use App\Reports\SalesReportService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportsController extends Controller
{
    public function index(SalesReportRequest $request): View
    {
        $validated = $request->validated();

        return view('admin.reports.index', [
            'startDate' => $validated['start_date'],
            'endDate' => $validated['end_date'],
            'productSort' => $validated['product_sort'],
            'report' => $validated['report'],
        ]);
    }

    public function data(SalesReportRequest $request, SalesReportService $reports): JsonResponse
    {
        return response()->json([
            'data' => $reports->dashboard(
                $request->period(),
                $request->validated('product_sort'),
            ),
        ]);
    }

    public function export(SalesReportRequest $request, SalesReportExport $export): StreamedResponse
    {
        $report = $request->validated('report');
        $period = $request->period();
        $spreadsheet = $export->build(
            $period,
            $report,
            $request->validated('product_sort'),
        );

        return response()->streamDownload(
            function () use ($spreadsheet): void {
                (new Xlsx($spreadsheet))->save('php://output');
                $spreadsheet->disconnectWorksheets();
            },
            $export->filename($period, $report),
            [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'private, max-age=0, must-revalidate',
            ],
        );
    }
}
