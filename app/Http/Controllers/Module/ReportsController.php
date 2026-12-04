<?php

declare(strict_types=1);

namespace App\Http\Controllers\Module;

use App\Exports\GeneralExportArray;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReportFilterRequest;
use App\Models\Branch;
use App\Models\Departments;
use App\Models\Shift;
use App\Models\Units;
use App\Services\EnterpriseReportService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Maatwebsite\Excel\Excel;

class ReportsController extends Controller
{
    protected string $title = 'Reports';

    public function __construct(
        private readonly EnterpriseReportService $reportService,
    ) {
        $this->middleware('autologout');
    }

    public function index(ReportFilterRequest $request): View
    {
        $validated = $request->validated();
        $activeReportType = (string) ($validated['report_type'] ?? 'detailed');
        $filters = $this->extractFilters($validated, $activeReportType);

        $user = $request->user();
        $scopedUserId = $user?->hasRole('Superadmin') ? null : $user?->id;

        $report = $this->reportService->build($activeReportType, $filters, $scopedUserId);
        $heads = $report['heads'];

        $config = [
            'data' => $report['rows'],
            'order' => [[0, 'asc']],
            'columns' => array_fill(0, count($heads), null),
        ];

        $range = [
            'All',
            'Today',
            'ThisMonth',
            'Custom',
        ];

        $configDateFilter = [
            'format' => 'YYYY-MM-DD',
            'endDate' => 'js:moment().format("YYYY-MM-DD")',
            'maxDate' => 'js:moment().format("YYYY-MM-DD")',
        ];

        $reportTypes = EnterpriseReportService::REPORT_LABELS;

        $branches = Branch::query()
            ->when($scopedUserId !== null, static fn ($q) => $q->where('user_id', $scopedUserId))
            ->orderBy('name')
            ->get(['id', 'name']);

        $departments = Departments::query()
            ->when($scopedUserId !== null, static fn ($q) => $q->where('user_id', $scopedUserId))
            ->orderBy('name')
            ->get(['id', 'name']);

        $units = Units::query()
            ->when($scopedUserId !== null, static fn ($q) => $q->where('user_id', $scopedUserId))
            ->orderBy('name')
            ->get(['id', 'name']);

        $shifts = Shift::query()
            ->when($scopedUserId !== null, static fn ($q) => $q->where('user_id', $scopedUserId))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('modules.reports.list', [
            'heads' => $heads,
            'config' => $config,
            'range' => $range,
            'configDateFilter' => $configDateFilter,
            'reportTypes' => $reportTypes,
            'activeReportType' => $activeReportType,
            'kpis' => $report['kpis'],
            'filters' => $filters,
            'branches' => $branches,
            'departments' => $departments,
            'units' => $units,
            'shifts' => $shifts,
            'statuses' => EnterpriseReportService::STATUS_OPTIONS,
            'clockMethods' => EnterpriseReportService::CLOCK_METHODS,
            'title' => $this->title,
            'table_title' => $this->title.' — '.($reportTypes[$activeReportType] ?? 'List'),
        ]);
    }

    public function export(ReportFilterRequest $request): GeneralExportArray|JsonResponse
    {
        $validated = $request->validated();
        $activeReportType = (string) ($validated['report_type'] ?? 'detailed');
        $filters = $this->extractFilters($validated, $activeReportType);

        $user = $request->user();
        $scopedUserId = $user?->hasRole('Superadmin') ? null : $user?->id;

        $report = $this->reportService->build($activeReportType, $filters, $scopedUserId);

        if ($report['export_rows'] === []) {
            return response()->json(['status' => false, 'message' => 'No content found. Unable to export']);
        }

        $format = (string) ($validated['format'] ?? 'xlsx');
        $writerType = $format === 'csv' ? Excel::CSV : Excel::XLSX;

        $filter = (string) $filters['filter'];
        $appendFilename = $filter === 'Custom'
            ? $filter.'_'.($filters['fromDate'] ?? '').'-'.($filters['toDate'] ?? '')
            : $filter;

        $filename = 'Attendance_'.$activeReportType.'_'.$appendFilename.'_'.Carbon::now()->format('Ymd_His').'.'.$format;

        return new GeneralExportArray(
            $report['export_headers'],
            $report['export_rows'],
            $filename,
            $writerType
        );
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{
     *     report_type: string,
     *     filter: string,
     *     fromDate: ?string,
     *     toDate: ?string,
     *     branch_id: ?int,
     *     department_id: ?int,
     *     unit_id: ?int,
     *     shift_id: ?int,
     *     status: ?string,
     *     clock_method: ?string
     * }
     */
    private function extractFilters(array $validated, string $activeReportType): array
    {
        return [
            'report_type' => $activeReportType,
            'filter' => (string) ($validated['filter'] ?? 'All'),
            'fromDate' => isset($validated['fromDate']) ? (string) $validated['fromDate'] : null,
            'toDate' => isset($validated['toDate']) ? (string) $validated['toDate'] : null,
            'branch_id' => isset($validated['branch_id']) ? (int) $validated['branch_id'] : null,
            'department_id' => isset($validated['department_id']) ? (int) $validated['department_id'] : null,
            'unit_id' => isset($validated['unit_id']) ? (int) $validated['unit_id'] : null,
            'shift_id' => isset($validated['shift_id']) ? (int) $validated['shift_id'] : null,
            'status' => isset($validated['status']) ? (string) $validated['status'] : null,
            'clock_method' => isset($validated['clock_method']) ? (string) $validated['clock_method'] : null,
        ];
    }
}
