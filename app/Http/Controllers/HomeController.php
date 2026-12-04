<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ChartFilterRequest;
use App\Services\AttendanceReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    private string $title = 'Dashboard';

    public function __construct(
        private readonly AttendanceReportService $reportService,
    ) {
        $this->middleware('autologout');
    }

    public function index(): View
    {
        $cardCounter = [
            'title' => 'Statistic',
            'theme' => 'default',
            'icon' => 'fas fa-lg fa-chart-line',
        ];

        $callouts = [
            'today' => [
                'theme' => 'info',
                'title' => 'Today',
                'title-class' => 'text-bold',
                'icon' => '',
                'class' => '',
                'value' => '<span class="text-success text-bold">Normal</span> : <span id="today-normal" class="h4">0</span><br> <span class="text-danger text-bold">Late</span> : <span id="today-late" class="h4">0</span>',
            ],
            'week' => [
                'theme' => 'info',
                'title' => 'Weekly',
                'title-class' => 'text-bold',
                'icon' => '',
                'class' => '',
                'value' => '<span class="text-success text-bold">Normal</span> : <span id="weekly-normal" class="h4">0</span><br> <span class="text-danger text-bold">Late</span> : <span id="weekly-late" class="h4">0</span>',
            ],
            'month' => [
                'theme' => 'info',
                'title' => 'Monthly',
                'title-class' => 'text-bold',
                'icon' => '',
                'class' => '',
                'value' => '<span class="text-success text-bold">Normal</span> : <span id="monthly-normal" class="h4">0</span><br> <span class="text-danger text-bold">Late</span> : <span id="monthly-late" class="h4">0</span>',
            ],
            'year' => [
                'theme' => 'info',
                'title' => 'Year To Date',
                'title-class' => 'text-bold',
                'icon' => '',
                'class' => '',
                'value' => '<span class="text-success text-bold">Normal</span> : <span id="yearly-normal" class="h4">0</span><br> <span class="text-danger text-bold">Late</span> : <span id="yearly-late" class="h4">0</span>',
            ],
        ];

        $range = [
            'Daily',
            'Monthly',
            'Yearly',
            'Custom',
        ];

        return view('home', [
            'title' => $this->title,
            'statCard' => $cardCounter,
            'callouts' => $callouts,
            'range' => $range,
        ]);
    }

    public function getData(Request $request): JsonResponse
    {
        $option = (string) $request->get('option', '');
        $result = $this->reportService->getPeriodCounts($option);

        return response()->json(['result' => $result]);
    }

    public function getChartData(ChartFilterRequest $request): JsonResponse
    {
        $filter = (string) ($request->validated('filter') ?? 'Daily');
        $dateFrom = $request->validated('fromDate');
        $dateTo = $request->validated('toDate');

        $response = $this->reportService->getChartSummary($filter, $dateFrom, $dateTo);

        return response()->json($response);
    }
}
