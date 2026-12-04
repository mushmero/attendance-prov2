<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ChartFilterRequest;
use App\Models\Attendance;
use App\Models\AttendanceRegularization;
use App\Models\LeaveRequest;
use App\Models\People;
use App\Services\AttendanceReportService;
use Carbon\Carbon;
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
                'icon' => 'fas fa-calendar-day',
                'class' => '',
                'value' => '<div class="ap-kpi-metrics"><div class="ap-kpi-metric"><span class="ap-pill ap-pill-success">Normal</span><span id="today-normal" class="ap-kpi-value">0</span></div><div class="ap-kpi-metric"><span class="ap-pill ap-pill-danger">Late</span><span id="today-late" class="ap-kpi-value">0</span></div></div>',
            ],
            'week' => [
                'theme' => 'info',
                'title' => 'Weekly',
                'title-class' => 'text-bold',
                'icon' => 'fas fa-calendar-week',
                'class' => '',
                'value' => '<div class="ap-kpi-metrics"><div class="ap-kpi-metric"><span class="ap-pill ap-pill-success">Normal</span><span id="weekly-normal" class="ap-kpi-value">0</span></div><div class="ap-kpi-metric"><span class="ap-pill ap-pill-danger">Late</span><span id="weekly-late" class="ap-kpi-value">0</span></div></div>',
            ],
            'month' => [
                'theme' => 'info',
                'title' => 'Monthly',
                'title-class' => 'text-bold',
                'icon' => 'fas fa-calendar-alt',
                'class' => '',
                'value' => '<div class="ap-kpi-metrics"><div class="ap-kpi-metric"><span class="ap-pill ap-pill-success">Normal</span><span id="monthly-normal" class="ap-kpi-value">0</span></div><div class="ap-kpi-metric"><span class="ap-pill ap-pill-danger">Late</span><span id="monthly-late" class="ap-kpi-value">0</span></div></div>',
            ],
            'year' => [
                'theme' => 'info',
                'title' => 'Year To Date',
                'title-class' => 'text-bold',
                'icon' => 'fas fa-chart-bar',
                'class' => '',
                'value' => '<div class="ap-kpi-metrics"><div class="ap-kpi-metric"><span class="ap-pill ap-pill-success">Normal</span><span id="yearly-normal" class="ap-kpi-value">0</span></div><div class="ap-kpi-metric"><span class="ap-pill ap-pill-danger">Late</span><span id="yearly-late" class="ap-kpi-value">0</span></div></div>',
            ],
        ];

        $range = [
            'Daily',
            'Monthly',
            'Yearly',
            'Custom',
        ];

        $userId = auth()->id();
        $todayStr = Carbon::today()->toDateString();
        $ownedPeopleNos = People::query()
            ->where('user_id', $userId)
            ->pluck('people_no');

        $absentToday = $ownedPeopleNos->isEmpty()
            ? 0
            : Attendance::query()
                ->whereIn('people_no', $ownedPeopleNos)
                ->where('status', 'Absent')
                ->where(function ($query) use ($todayStr): void {
                    $query->whereDate('scheduled_in', $todayStr)
                        ->orWhereDate('created_at', $todayStr);
                })
                ->count();

        $pendingApprovals = LeaveRequest::query()
            ->where('user_id', $userId)
            ->where('status', LeaveRequest::STATUS_PENDING)
            ->count()
            + AttendanceRegularization::query()
                ->where('user_id', $userId)
                ->where('status', AttendanceRegularization::STATUS_PENDING)
                ->count();

        return view('home', [
            'title' => $this->title,
            'statCard' => $cardCounter,
            'callouts' => $callouts,
            'range' => $range,
            'absentToday' => $absentToday,
            'pendingApprovals' => $pendingApprovals,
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
