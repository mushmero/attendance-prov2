<?php

declare(strict_types=1);

namespace App\Http\Controllers\Module;

use App\Exports\GeneralExportArray;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReportFilterRequest;
use App\Services\AttendanceReportService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Maatwebsite\Excel\Excel;

class ReportsController extends Controller
{
    protected string $title = 'Reports';

    /** @var array<int, string> */
    protected array $headers = [
        'Date',
        'Staff No',
        'Clock In',
        'Clock Out',
        'Status',
    ];

    protected string $exportFormat = 'xlsx';

    protected string $writerType = Excel::XLSX;

    public function __construct(
        private readonly AttendanceReportService $reportService,
    ) {
        $this->middleware('autologout');
    }

    public function index(ReportFilterRequest $request): View
    {
        $data = [];
        $filter = (string) ($request->validated('filter') ?? 'All');
        $dateFrom = $request->validated('fromDate');
        $dateTo = $request->validated('toDate');

        $array = $this->reportService->getFilteredAttendances($filter, $dateFrom, $dateTo);

        $heads = $this->headers;
        array_unshift($heads, '#');
        $count = 0;

        foreach ($array as $arr) {
            $count++;
            $data[] = [
                $count,
                Carbon::parse($arr->created_at)->format('d/m/Y'),
                e($arr->people_no),
                $arr->clock_in ? Carbon::parse($arr->clock_in)->format('d/m/Y h:i:s A') : '',
                $arr->clock_out ? Carbon::parse($arr->clock_out)->format('d/m/Y h:i:s A') : '',
                e($arr->status),
            ];
        }

        $config = [
            'data' => $data,
            'order' => [[0, 'asc']],
            'columns' => [null, null, null, null, null, null],
        ];

        $range = [
            'All',
            'Today',
            'Custom',
        ];

        $configDateFilter = [
            'format' => 'YYYY-MM-DD',
            'endDate' => 'js:moment().format("YYYY-MM-DD")',
            'maxDate' => 'js:moment().format("YYYY-MM-DD")',
        ];

        return view('modules.reports.list', [
            'heads' => $heads,
            'config' => $config,
            'range' => $range,
            'configDateFilter' => $configDateFilter,
            'title' => $this->title,
            'table_title' => $this->title.' List',
        ]);
    }

    public function export(ReportFilterRequest $request): GeneralExportArray|JsonResponse
    {
        $filter = (string) ($request->validated('filter') ?? 'All');
        $dateFrom = $request->validated('fromDate');
        $dateTo = $request->validated('toDate');

        $result = $this->reportService->getFilteredAttendances($filter, $dateFrom, $dateTo);

        if ($result->isEmpty()) {
            return response()->json(['status' => false, 'message' => 'No content found. Unable to export']);
        }

        $data = [];
        foreach ($result as $arr) {
            $data[] = [
                Carbon::parse($arr->created_at)->format('d/m/Y'),
                $arr->people_no,
                $arr->clock_in ? Carbon::parse($arr->clock_in)->format('d/m/Y h:i:s A') : '',
                $arr->clock_out ? Carbon::parse($arr->clock_out)->format('d/m/Y h:i:s A') : '',
                $arr->status,
            ];
        }

        $appendFilename = $filter === 'Custom' ? $filter.'_'.$dateFrom.'-'.$dateTo : $filter;
        $filename = 'Attendance_'.$this->title.'_'.$appendFilename.'_'.Carbon::now()->format('Ymd').'_'.Carbon::now()->format('his').'.'.$this->exportFormat;

        return new GeneralExportArray($this->headers, $data, $filename, $this->writerType);
    }
}
