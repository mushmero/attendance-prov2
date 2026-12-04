<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\People;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

class PayrollSummaryService
{
    public function __construct(
        private readonly ShiftResolverService $shiftResolver,
    ) {}

    /**
     * Compute per-employee pay-period summary metrics.
     *
     * @return Collection<int, array{
     *     people_id: int,
     *     people_no: string,
     *     fullname: string,
     *     department: string,
     *     branch: string,
     *     employment_status: string,
     *     scheduled_days: int,
     *     present_days: int,
     *     late_count: int,
     *     late_minutes: int,
     *     early_leave_minutes: int,
     *     absent_days: int,
     *     paid_leave_days: float,
     *     unpaid_leave_days: float,
     *     worked_hours: float,
     *     overtime_hours: float
     * }>
     */
    public function summarize(
        Carbon $fromDate,
        Carbon $toDate,
        ?int $userId = null,
        ?int $departmentId = null,
        ?int $branchId = null,
    ): Collection {
        $start = $fromDate->copy()->startOfDay();
        $end = $toDate->copy()->endOfDay();

        $people = $this->loadPeople($userId, $departmentId, $branchId);
        if ($people->isEmpty()) {
            return collect();
        }

        $attendancesByPerson = $this->loadAttendances($people, $start, $end);
        $leavesByPerson = $this->loadApprovedLeaves($people, $start, $end);
        $period = CarbonPeriod::create($start->copy()->startOfDay(), $end->copy()->startOfDay());

        return $people->map(function (People $person) use ($attendancesByPerson, $leavesByPerson, $period): array {
            $personAttendances = $attendancesByPerson->get($person->people_no, collect());
            $personLeaves = $leavesByPerson->get($person->id, collect());

            $scheduledDays = 0;
            $paidLeaveDays = 0.0;
            $unpaidLeaveDays = 0.0;

            foreach ($period as $day) {
                $shift = $this->shiftResolver->resolveForPerson($person, $day);
                $isHoliday = $this->shiftResolver->isHoliday($day, $person);

                if ($shift !== null && $this->shiftResolver->isWorkDay($shift, $day) && ! $isHoliday) {
                    $scheduledDays++;
                }

                $dayStr = $day->toDateString();
                foreach ($personLeaves as $leave) {
                    if ($dayStr >= $leave->start_date->toDateString() && $dayStr <= $leave->end_date->toDateString()) {
                        $increment = ($leave->half_day !== 'none' && $leave->start_date->isSameDay($leave->end_date))
                            ? 0.5
                            : 1.0;

                        if ($leave->leaveType?->is_paid ?? true) {
                            $paidLeaveDays += $increment;
                        } else {
                            $unpaidLeaveDays += $increment;
                        }
                    }
                }
            }

            $presentDays = $personAttendances->filter(static fn (Attendance $row): bool => $row->clock_in !== null)->count();
            $lateCount = $personAttendances->filter(
                static fn (Attendance $row): bool => (int) $row->late_minutes > 0 || $row->status === 'Late'
            )->count();
            $lateMinutes = (int) $personAttendances->sum('late_minutes');
            $earlyLeaveMinutes = (int) $personAttendances->sum('early_leave_minutes');
            $absentDays = $personAttendances->where('status', 'Absent')->count();
            $workedMinutes = (int) $personAttendances->sum('worked_minutes');
            $overtimeMinutes = (int) $personAttendances->sum('overtime_minutes');

            return [
                'people_id' => (int) $person->id,
                'people_no' => (string) $person->people_no,
                'fullname' => (string) $person->fullname,
                'department' => (string) ($person->department?->name ?? '-'),
                'branch' => (string) ($person->branch?->name ?? '-'),
                'employment_status' => (string) ($person->employment_status ?? People::STATUS_ACTIVE),
                'scheduled_days' => $scheduledDays,
                'present_days' => $presentDays,
                'late_count' => $lateCount,
                'late_minutes' => $lateMinutes,
                'early_leave_minutes' => $earlyLeaveMinutes,
                'absent_days' => $absentDays,
                'paid_leave_days' => round($paidLeaveDays, 2),
                'unpaid_leave_days' => round($unpaidLeaveDays, 2),
                'worked_hours' => round($workedMinutes / 60, 2),
                'overtime_hours' => round($overtimeMinutes / 60, 2),
            ];
        })->values();
    }

    /**
     * Build a date-by-date status pill matrix (P, L, A, LV, H, -).
     *
     * @return array{dates: list<string>, rows: list<array{person: People, cells: array<string, string>}>}
     */
    public function timesheetMatrix(
        Carbon $fromDate,
        Carbon $toDate,
        ?int $userId = null,
        ?int $departmentId = null,
        ?int $branchId = null,
    ): array {
        $start = $fromDate->copy()->startOfDay();
        $end = $toDate->copy()->endOfDay();

        $people = $this->loadPeople($userId, $departmentId, $branchId);
        $period = CarbonPeriod::create($start->copy()->startOfDay(), $end->copy()->startOfDay());

        $dates = [];
        foreach ($period as $day) {
            $dates[] = $day->toDateString();
        }

        if ($people->isEmpty()) {
            return ['dates' => $dates, 'rows' => []];
        }

        $attendancesByPerson = $this->loadAttendances($people, $start, $end);
        $leavesByPerson = $this->loadApprovedLeaves($people, $start, $end);

        $rows = [];
        foreach ($people as $person) {
            $personAttendances = $attendancesByPerson->get($person->people_no, collect())
                ->keyBy(static function (Attendance $row): string {
                    $anchor = $row->clock_in ?? $row->scheduled_in ?? $row->created_at;

                    return $anchor ? Carbon::parse($anchor)->toDateString() : '';
                });

            $personLeaves = $leavesByPerson->get($person->id, collect());
            $cells = [];

            foreach ($dates as $dateStr) {
                $day = Carbon::parse($dateStr);
                /** @var Attendance|null $att */
                $att = $personAttendances->get($dateStr);

                $onLeave = $personLeaves->contains(
                    static fn (LeaveRequest $leave): bool => $dateStr >= $leave->start_date->toDateString()
                        && $dateStr <= $leave->end_date->toDateString()
                );

                if ($this->shiftResolver->isHoliday($day, $person) || $att?->status === 'Holiday') {
                    $cells[$dateStr] = 'H';
                } elseif ($att?->status === 'On Leave' || $onLeave) {
                    $cells[$dateStr] = 'LV';
                } elseif ($att !== null && $att->clock_in !== null) {
                    $isLate = (int) $att->late_minutes > 0 || $att->status === 'Late';
                    $cells[$dateStr] = $isLate ? 'L' : 'P';
                } elseif ($att?->status === 'Absent') {
                    $cells[$dateStr] = 'A';
                } else {
                    $cells[$dateStr] = '-';
                }
            }

            $rows[] = [
                'person' => $person,
                'cells' => $cells,
            ];
        }

        return [
            'dates' => $dates,
            'rows' => $rows,
        ];
    }

    /**
     * @return Collection<int, People>
     */
    private function loadPeople(?int $userId, ?int $departmentId, ?int $branchId): Collection
    {
        return People::query()
            ->with(['department', 'branch', 'unit'])
            ->when($userId !== null, static function ($query) use ($userId): void {
                $query->where('user_id', $userId);
            })
            ->when($departmentId !== null, static function ($query) use ($departmentId): void {
                $query->where('department_id', $departmentId);
            })
            ->when($branchId !== null, static function ($query) use ($branchId): void {
                $query->where('branch_id', $branchId);
            })
            ->orderBy('fullname')
            ->get();
    }

    /**
     * @param  Collection<int, People>  $people
     * @return Collection<string, Collection<int, Attendance>>
     */
    private function loadAttendances(Collection $people, Carbon $start, Carbon $end): Collection
    {
        $peopleNos = $people->pluck('people_no')->filter()->values()->all();
        if ($peopleNos === []) {
            return collect();
        }

        return Attendance::query()
            ->whereIn('people_no', $peopleNos)
            ->where(static function ($query) use ($start, $end): void {
                $query->whereBetween('clock_in', [$start, $end])
                    ->orWhere(static function ($nullClock) use ($start, $end): void {
                        $nullClock->whereNull('clock_in')
                            ->whereBetween('scheduled_in', [$start, $end]);
                    });
            })
            ->get()
            ->groupBy('people_no');
    }

    /**
     * @param  Collection<int, People>  $people
     * @return Collection<int, Collection<int, LeaveRequest>>
     */
    private function loadApprovedLeaves(Collection $people, Carbon $start, Carbon $end): Collection
    {
        $peopleIds = $people->pluck('id')->all();
        if ($peopleIds === []) {
            return collect();
        }

        return LeaveRequest::query()
            ->with('leaveType')
            ->whereIn('people_id', $peopleIds)
            ->where('status', LeaveRequest::STATUS_APPROVED)
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->get()
            ->groupBy('people_id');
    }
}
