<?php

declare(strict_types=1);

namespace App\Http\Controllers\Module;

use App\Exports\GeneralExportArray;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Departments;
use App\Services\PayrollSummaryService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Maatwebsite\Excel\Excel;

class PayrollSummaryController extends Controller
{
    protected string $title = 'Payroll Summary';

    /** @var array<int, string> */
    protected array $headers = [
        'Staff No',
        'Fullname',
        'Department',
        'Branch',
        'Status',
        'Scheduled Days',
        'Present Days',
        'Late Count',
        'Late Mins',
        'Early Leave Mins',
        'Absent Days',
        'Paid Leave Days',
        'Unpaid Leave Days',
        'Worked Hours',
        'OT Hours',
    ];

    public function __construct(
        private readonly PayrollSummaryService $payrollSummaryService,
    ) {
        $this->middleware('autologout');
    }

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
            'department_id' => ['nullable', 'integer', 'exists:module_departments,id'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
        ]);

        $fromDate = isset($validated['from_date'])
            ? Carbon::parse((string) $validated['from_date'])->startOfDay()
            : Carbon::now()->startOfMonth();
        $toDate = isset($validated['to_date'])
            ? Carbon::parse((string) $validated['to_date'])->endOfDay()
            : Carbon::now()->endOfMonth();

        if ($fromDate->diffInDays($toDate) > 93) {
            throw ValidationException::withMessages([
                'to_date' => 'Date range cannot exceed 93 days.',
            ]);
        }

        $user = auth()->user();
        $scopedUserId = $user?->hasRole('Superadmin') ? null : auth()->id();
        $departmentId = isset($validated['department_id']) ? (int) $validated['department_id'] : null;
        $branchId = isset($validated['branch_id']) ? (int) $validated['branch_id'] : null;

        $summary = $this->payrollSummaryService->summarize(
            fromDate: $fromDate,
            toDate: $toDate,
            userId: $scopedUserId,
            departmentId: $departmentId,
            branchId: $branchId,
        );

        $matrix = $this->payrollSummaryService->timesheetMatrix(
            fromDate: $fromDate,
            toDate: $toDate,
            userId: $scopedUserId,
            departmentId: $departmentId,
            branchId: $branchId,
        );

        $departments = Departments::query()
            ->when($scopedUserId !== null, static function ($query) use ($scopedUserId): void {
                $query->where('user_id', $scopedUserId);
            })
            ->orderBy('name')
            ->get();

        $branches = Branch::query()
            ->when($scopedUserId !== null, static function ($query) use ($scopedUserId): void {
                $query->where('user_id', $scopedUserId);
            })
            ->orderBy('name')
            ->get();

        return view('modules.payroll_summary.index', [
            'title' => $this->title,
            'table_title' => $this->title,
            'summary' => $summary,
            'matrix' => $matrix,
            'fromDate' => $fromDate->toDateString(),
            'toDate' => $toDate->toDateString(),
            'departmentId' => $departmentId,
            'branchId' => $branchId,
            'departments' => $departments,
            'branches' => $branches,
        ]);
    }

    public function export(Request $request): GeneralExportArray|JsonResponse
    {
        $validated = $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
            'department_id' => ['nullable', 'integer', 'exists:module_departments,id'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
        ]);

        $fromDate = isset($validated['from_date'])
            ? Carbon::parse((string) $validated['from_date'])->startOfDay()
            : Carbon::now()->startOfMonth();
        $toDate = isset($validated['to_date'])
            ? Carbon::parse((string) $validated['to_date'])->endOfDay()
            : Carbon::now()->endOfMonth();

        if ($fromDate->diffInDays($toDate) > 93) {
            throw ValidationException::withMessages([
                'to_date' => 'Date range cannot exceed 93 days.',
            ]);
        }

        $user = auth()->user();
        $scopedUserId = $user?->hasRole('Superadmin') ? null : auth()->id();
        $departmentId = isset($validated['department_id']) ? (int) $validated['department_id'] : null;
        $branchId = isset($validated['branch_id']) ? (int) $validated['branch_id'] : null;

        $summary = $this->payrollSummaryService->summarize(
            fromDate: $fromDate,
            toDate: $toDate,
            userId: $scopedUserId,
            departmentId: $departmentId,
            branchId: $branchId,
        );

        if ($summary->isEmpty()) {
            return response()->json(['status' => false, 'message' => 'No records found to export.']);
        }

        $rows = $summary->map(static fn (array $item): array => [
            $item['people_no'],
            $item['fullname'],
            $item['department'],
            $item['branch'],
            $item['employment_status'],
            $item['scheduled_days'],
            $item['present_days'],
            $item['late_count'],
            $item['late_minutes'],
            $item['early_leave_minutes'],
            $item['absent_days'],
            $item['paid_leave_days'],
            $item['unpaid_leave_days'],
            $item['worked_hours'],
            $item['overtime_hours'],
        ])->all();

        $filename = 'Payroll_Summary_'.$fromDate->format('Ymd').'_'.$toDate->format('Ymd').'.xlsx';

        return new GeneralExportArray($this->headers, $rows, $filename, Excel::XLSX);
    }
}
