<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Attendance;
use App\Models\AttendanceRegularization;
use App\Models\Device;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\People;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class EnterpriseReportService
{
    public const MAX_CUSTOM_RANGE_DAYS = 93;

    /**
     * @var list<string>
     */
    public const REPORT_TYPES = [
        'detailed',
        'department_summary',
        'lateness',
        'overtime',
        'leaves',
        'regularizations',
        'devices',
    ];

    /**
     * @var array<string, string>
     */
    public const REPORT_LABELS = [
        'detailed' => 'Detailed Logs',
        'department_summary' => 'Branch & Dept Summary',
        'lateness' => 'Lateness & Absence',
        'overtime' => 'Overtime & Hours',
        'leaves' => 'Leave Utilization',
        'regularizations' => 'Regularization Audit',
        'devices' => 'Device & Channels',
    ];

    /**
     * @var list<string>
     */
    public const STATUS_OPTIONS = [
        'Normal',
        'Late',
        'Absent',
        'On Leave',
        'Incomplete',
        'pending',
        'approved',
        'rejected',
    ];

    /**
     * @var list<string>
     */
    public const CLOCK_METHODS = [
        'kiosk',
        'nfc_card',
        'apple_nfc',
        'android_nfc',
        'thumbprint',
        'face',
        'mobile',
    ];

    /**
     * Build a report dataset, headers, export rows, and KPI summary.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     heads: list<string>,
     *     rows: list<list<string|int|float>>,
     *     export_headers: list<string>,
     *     export_rows: list<list<string|int|float>>,
     *     kpis: array{total_records: int, on_time: int, late_or_absent: int, total_ot_hours: float}
     * }
     */
    public function build(string $reportType, array $filters, ?int $scopedUserId): array
    {
        $type = in_array($reportType, self::REPORT_TYPES, true) ? $reportType : 'detailed';
        $dateRange = $this->resolveDateRange($filters);

        return match ($type) {
            'department_summary' => $this->buildDepartmentSummary($filters, $dateRange, $scopedUserId),
            'lateness' => $this->buildLateness($filters, $dateRange, $scopedUserId),
            'overtime' => $this->buildOvertime($filters, $dateRange, $scopedUserId),
            'leaves' => $this->buildLeaves($filters, $dateRange, $scopedUserId),
            'regularizations' => $this->buildRegularizations($filters, $dateRange, $scopedUserId),
            'devices' => $this->buildDevices($filters, $dateRange, $scopedUserId),
            default => $this->buildDetailed($filters, $dateRange, $scopedUserId),
        };
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  array{0: Carbon, 1: Carbon}|null  $dateRange
     * @return array{
     *     heads: list<string>,
     *     rows: list<list<string|int|float>>,
     *     export_headers: list<string>,
     *     export_rows: list<list<string|int|float>>,
     *     kpis: array{total_records: int, on_time: int, late_or_absent: int, total_ot_hours: float}
     * }
     */
    private function buildDetailed(array $filters, ?array $dateRange, ?int $scopedUserId): array
    {
        $exportHeaders = [
            'Date',
            'Staff No',
            'Full Name',
            'Branch',
            'Department',
            'Unit',
            'Shift',
            'Clock In',
            'Clock Out',
            'Late Mins',
            'Early Leave Mins',
            'Worked Hours',
            'OT Mins',
            'Method',
            'Device',
            'Status',
        ];

        $attendances = $this->attendanceQuery($filters, $dateRange, $scopedUserId)
            ->with(['person.branch', 'person.department', 'person.unit', 'shift', 'device'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $exportRows = [];
        $onTime = 0;
        $lateOrAbsent = 0;
        $totalOtMins = 0;

        foreach ($attendances as $att) {
            $status = (string) ($att->status ?? '');
            if ($status === 'Normal') {
                $onTime++;
            } elseif (in_array($status, ['Late', 'Absent', 'Incomplete'], true)) {
                $lateOrAbsent++;
            }

            $otMins = (int) ($att->overtime_minutes ?? 0);
            $totalOtMins += $otMins;

            $exportRows[] = [
                $att->created_at ? Carbon::parse($att->created_at)->format('d/m/Y') : '',
                (string) $att->people_no,
                (string) ($att->person?->fullname ?? '-'),
                (string) ($att->person?->branch?->name ?? '-'),
                (string) ($att->person?->department?->name ?? '-'),
                (string) ($att->person?->unit?->name ?? '-'),
                (string) ($att->shift?->name ?? '-'),
                $att->clock_in ? Carbon::parse($att->clock_in)->format('d/m/Y h:i:s A') : '',
                $att->clock_out ? Carbon::parse($att->clock_out)->format('d/m/Y h:i:s A') : '',
                (int) ($att->late_minutes ?? 0),
                (int) ($att->early_leave_minutes ?? 0),
                round(((int) ($att->worked_minutes ?? 0)) / 60, 2),
                $otMins,
                (string) ($att->clock_method ?? 'kiosk'),
                (string) ($att->device?->name ?? ($att->device_id ?? '-')),
                $status,
            ];
        }

        return $this->finalizePayload($exportHeaders, $exportRows, [
            'total_records' => count($exportRows),
            'on_time' => $onTime,
            'late_or_absent' => $lateOrAbsent,
            'total_ot_hours' => round($totalOtMins / 60, 2),
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  array{0: Carbon, 1: Carbon}|null  $dateRange
     * @return array{
     *     heads: list<string>,
     *     rows: list<list<string|int|float>>,
     *     export_headers: list<string>,
     *     export_rows: list<list<string|int|float>>,
     *     kpis: array{total_records: int, on_time: int, late_or_absent: int, total_ot_hours: float}
     * }
     */
    private function buildDepartmentSummary(array $filters, ?array $dateRange, ?int $scopedUserId): array
    {
        $exportHeaders = [
            'Branch',
            'Department',
            'Headcount',
            'Present',
            'Late',
            'Absent',
            'On Leave',
            'Attendance Rate %',
            'Worked Hours',
            'OT Hours',
        ];

        $people = $this->peopleQuery($filters, $scopedUserId)
            ->with(['branch', 'department'])
            ->get();

        $peopleNos = $people->pluck('people_no')->filter()->values();
        $attendancesByPerson = collect();

        if ($peopleNos->isNotEmpty()) {
            $attendancesByPerson = $this->attendanceQuery($filters, $dateRange, $scopedUserId)
                ->whereIn('people_no', $peopleNos)
                ->get()
                ->groupBy('people_no');
        }

        /** @var array<string, array{branch: string, department: string, headcount: int, present: int, late: int, absent: int, on_leave: int, worked_mins: int, ot_mins: int}> $groups */
        $groups = [];

        foreach ($people as $person) {
            $branchName = (string) ($person->branch?->name ?? 'Unassigned');
            $deptName = (string) ($person->department?->name ?? 'Unassigned');
            $key = $branchName.'|'.$deptName;

            if (! isset($groups[$key])) {
                $groups[$key] = [
                    'branch' => $branchName,
                    'department' => $deptName,
                    'headcount' => 0,
                    'present' => 0,
                    'late' => 0,
                    'absent' => 0,
                    'on_leave' => 0,
                    'worked_mins' => 0,
                    'ot_mins' => 0,
                ];
            }

            $groups[$key]['headcount']++;

            /** @var Collection<int, Attendance> $personAtts */
            $personAtts = $attendancesByPerson->get((string) $person->people_no, collect());
            foreach ($personAtts as $att) {
                $status = (string) ($att->status ?? '');
                if ($status === 'Normal') {
                    $groups[$key]['present']++;
                } elseif ($status === 'Late') {
                    $groups[$key]['present']++;
                    $groups[$key]['late']++;
                } elseif ($status === 'Absent') {
                    $groups[$key]['absent']++;
                } elseif ($status === 'On Leave') {
                    $groups[$key]['on_leave']++;
                }

                $groups[$key]['worked_mins'] += (int) ($att->worked_minutes ?? 0);
                $groups[$key]['ot_mins'] += (int) ($att->overtime_minutes ?? 0);
            }
        }

        ksort($groups);

        $exportRows = [];
        $onTimeTotal = 0;
        $lateOrAbsentTotal = 0;
        $totalOtMins = 0;

        foreach ($groups as $g) {
            $denominator = $g['present'] + $g['absent'];
            $rate = $denominator > 0 ? round(($g['present'] / $denominator) * 100, 1) : 0.0;
            $workedHours = round($g['worked_mins'] / 60, 2);
            $otHours = round($g['ot_mins'] / 60, 2);

            $onTimeTotal += max(0, $g['present'] - $g['late']);
            $lateOrAbsentTotal += $g['late'] + $g['absent'];
            $totalOtMins += $g['ot_mins'];

            $exportRows[] = [
                $g['branch'],
                $g['department'],
                $g['headcount'],
                $g['present'],
                $g['late'],
                $g['absent'],
                $g['on_leave'],
                $rate,
                $workedHours,
                $otHours,
            ];
        }

        return $this->finalizePayload($exportHeaders, $exportRows, [
            'total_records' => count($exportRows),
            'on_time' => $onTimeTotal,
            'late_or_absent' => $lateOrAbsentTotal,
            'total_ot_hours' => round($totalOtMins / 60, 2),
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  array{0: Carbon, 1: Carbon}|null  $dateRange
     * @return array{
     *     heads: list<string>,
     *     rows: list<list<string|int|float>>,
     *     export_headers: list<string>,
     *     export_rows: list<list<string|int|float>>,
     *     kpis: array{total_records: int, on_time: int, late_or_absent: int, total_ot_hours: float}
     * }
     */
    private function buildLateness(array $filters, ?array $dateRange, ?int $scopedUserId): array
    {
        $exportHeaders = [
            'Staff No',
            'Full Name',
            'Branch',
            'Department',
            'Late Count',
            'Total Late Mins',
            'Absent Count',
            'Incomplete Count',
        ];

        $attendances = $this->attendanceQuery($filters, $dateRange, $scopedUserId)
            ->with(['person.branch', 'person.department'])
            ->get();

        /** @var array<string, array{staff_no: string, fullname: string, branch: string, department: string, late_count: int, late_mins: int, absent_count: int, incomplete_count: int}> $staff */
        $staff = [];
        $normalCount = 0;

        foreach ($attendances as $att) {
            $status = (string) ($att->status ?? '');
            $lateMins = (int) ($att->late_minutes ?? 0);

            if ($status === 'Normal' && $lateMins === 0) {
                $normalCount++;
            }

            $isLate = $status === 'Late' || $lateMins > 0;
            $isAbsent = $status === 'Absent';
            $isIncomplete = $status === 'Incomplete';

            if (! $isLate && ! $isAbsent && ! $isIncomplete) {
                continue;
            }

            $no = (string) $att->people_no;
            if (! isset($staff[$no])) {
                $staff[$no] = [
                    'staff_no' => $no,
                    'fullname' => (string) ($att->person?->fullname ?? '-'),
                    'branch' => (string) ($att->person?->branch?->name ?? '-'),
                    'department' => (string) ($att->person?->department?->name ?? '-'),
                    'late_count' => 0,
                    'late_mins' => 0,
                    'absent_count' => 0,
                    'incomplete_count' => 0,
                ];
            }

            if ($isLate) {
                $staff[$no]['late_count']++;
                $staff[$no]['late_mins'] += $lateMins;
            }
            if ($isAbsent) {
                $staff[$no]['absent_count']++;
            }
            if ($isIncomplete) {
                $staff[$no]['incomplete_count']++;
            }
        }

        uasort($staff, static function (array $a, array $b): int {
            return [$b['late_count'], $b['late_mins'], $b['absent_count'], $b['incomplete_count']]
                <=> [$a['late_count'], $a['late_mins'], $a['absent_count'], $a['incomplete_count']];
        });

        $exportRows = [];
        $lateOrAbsent = 0;

        foreach ($staff as $row) {
            $lateOrAbsent += $row['late_count'] + $row['absent_count'] + $row['incomplete_count'];
            $exportRows[] = [
                $row['staff_no'],
                $row['fullname'],
                $row['branch'],
                $row['department'],
                $row['late_count'],
                $row['late_mins'],
                $row['absent_count'],
                $row['incomplete_count'],
            ];
        }

        return $this->finalizePayload($exportHeaders, $exportRows, [
            'total_records' => count($exportRows),
            'on_time' => $normalCount,
            'late_or_absent' => $lateOrAbsent,
            'total_ot_hours' => 0.0,
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  array{0: Carbon, 1: Carbon}|null  $dateRange
     * @return array{
     *     heads: list<string>,
     *     rows: list<list<string|int|float>>,
     *     export_headers: list<string>,
     *     export_rows: list<list<string|int|float>>,
     *     kpis: array{total_records: int, on_time: int, late_or_absent: int, total_ot_hours: float}
     * }
     */
    private function buildOvertime(array $filters, ?array $dateRange, ?int $scopedUserId): array
    {
        $exportHeaders = [
            'Staff No',
            'Full Name',
            'Branch',
            'Department',
            'Present Days',
            'Regular Hours',
            'OT Hours',
            'Total Worked Hours',
        ];

        $attendances = $this->attendanceQuery($filters, $dateRange, $scopedUserId)
            ->with(['person.branch', 'person.department'])
            ->get();

        /** @var array<string, array{staff_no: string, fullname: string, branch: string, department: string, present_days: int, worked_mins: int, ot_mins: int}> $staff */
        $staff = [];

        foreach ($attendances as $att) {
            $no = (string) $att->people_no;
            if (! isset($staff[$no])) {
                $staff[$no] = [
                    'staff_no' => $no,
                    'fullname' => (string) ($att->person?->fullname ?? '-'),
                    'branch' => (string) ($att->person?->branch?->name ?? '-'),
                    'department' => (string) ($att->person?->department?->name ?? '-'),
                    'present_days' => 0,
                    'worked_mins' => 0,
                    'ot_mins' => 0,
                ];
            }

            if (in_array((string) ($att->status ?? ''), ['Normal', 'Late'], true) || $att->clock_in !== null) {
                $staff[$no]['present_days']++;
            }

            $staff[$no]['worked_mins'] += (int) ($att->worked_minutes ?? 0);
            $staff[$no]['ot_mins'] += (int) ($att->overtime_minutes ?? 0);
        }

        uasort($staff, static function (array $a, array $b): int {
            return [$b['ot_mins'], $b['worked_mins']] <=> [$a['ot_mins'], $a['worked_mins']];
        });

        $exportRows = [];
        $totalPresentDays = 0;
        $totalOtMins = 0;

        foreach ($staff as $row) {
            $regularMins = max(0, $row['worked_mins'] - $row['ot_mins']);
            $otHours = round($row['ot_mins'] / 60, 2);
            $totalPresentDays += $row['present_days'];
            $totalOtMins += $row['ot_mins'];

            $exportRows[] = [
                $row['staff_no'],
                $row['fullname'],
                $row['branch'],
                $row['department'],
                $row['present_days'],
                round($regularMins / 60, 2),
                $otHours,
                round($row['worked_mins'] / 60, 2),
            ];
        }

        return $this->finalizePayload($exportHeaders, $exportRows, [
            'total_records' => count($exportRows),
            'on_time' => $totalPresentDays,
            'late_or_absent' => 0,
            'total_ot_hours' => round($totalOtMins / 60, 2),
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  array{0: Carbon, 1: Carbon}|null  $dateRange
     * @return array{
     *     heads: list<string>,
     *     rows: list<list<string|int|float>>,
     *     export_headers: list<string>,
     *     export_rows: list<list<string|int|float>>,
     *     kpis: array{total_records: int, on_time: int, late_or_absent: int, total_ot_hours: float}
     * }
     */
    private function buildLeaves(array $filters, ?array $dateRange, ?int $scopedUserId): array
    {
        $exportHeaders = [
            'Staff No',
            'Full Name',
            'Department',
            'Leave Type',
            'Year',
            'Entitled Days',
            'Used Days',
            'Remaining Days',
            'Pending Requests',
            'Approved Requests',
        ];

        $balanceQuery = LeaveBalance::query()
            ->with(['person.department', 'leaveType'])
            ->when($scopedUserId !== null, static function (Builder $query) use ($scopedUserId): void {
                $query->where('user_id', $scopedUserId);
            });

        $this->applyPersonSubFilters($balanceQuery, $filters);

        if ($dateRange !== null) {
            $years = array_unique([$dateRange[0]->year, $dateRange[1]->year]);
            $balanceQuery->whereIn('year', $years);
        }

        $balances = $balanceQuery
            ->orderByDesc('year')
            ->orderBy('people_id')
            ->get();

        $requestQuery = LeaveRequest::query()
            ->when($scopedUserId !== null, static function (Builder $query) use ($scopedUserId): void {
                $query->where('user_id', $scopedUserId);
            })
            ->when($dateRange !== null, static function (Builder $query) use ($dateRange): void {
                $query->whereBetween('start_date', [$dateRange[0]->toDateString(), $dateRange[1]->toDateString()]);
            });

        $this->applyPersonSubFilters($requestQuery, $filters);

        if (! empty($filters['status'])) {
            $requestQuery->where('status', (string) $filters['status']);
        }

        $requestCounts = [];
        foreach ($requestQuery->get(['people_id', 'leave_type_id', 'status']) as $req) {
            $key = $req->people_id.':'.$req->leave_type_id;
            if (! isset($requestCounts[$key])) {
                $requestCounts[$key] = ['pending' => 0, 'approved' => 0];
            }
            if ($req->status === LeaveRequest::STATUS_PENDING) {
                $requestCounts[$key]['pending']++;
            } elseif ($req->status === LeaveRequest::STATUS_APPROVED) {
                $requestCounts[$key]['approved']++;
            }
        }

        $exportRows = [];
        $approvedTotal = 0;
        $pendingTotal = 0;

        foreach ($balances as $balance) {
            $key = $balance->people_id.':'.$balance->leave_type_id;
            $pending = $requestCounts[$key]['pending'] ?? 0;
            $approved = $requestCounts[$key]['approved'] ?? 0;
            $approvedTotal += $approved;
            $pendingTotal += $pending;

            $exportRows[] = [
                (string) ($balance->person?->people_no ?? '-'),
                (string) ($balance->person?->fullname ?? '-'),
                (string) ($balance->person?->department?->name ?? '-'),
                (string) ($balance->leaveType?->name ?? '-'),
                (int) $balance->year,
                round((float) $balance->entitled_days, 2),
                round((float) $balance->used_days, 2),
                $balance->remainingDays(),
                $pending,
                $approved,
            ];
        }

        return $this->finalizePayload($exportHeaders, $exportRows, [
            'total_records' => count($exportRows),
            'on_time' => $approvedTotal,
            'late_or_absent' => $pendingTotal,
            'total_ot_hours' => 0.0,
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  array{0: Carbon, 1: Carbon}|null  $dateRange
     * @return array{
     *     heads: list<string>,
     *     rows: list<list<string|int|float>>,
     *     export_headers: list<string>,
     *     export_rows: list<list<string|int|float>>,
     *     kpis: array{total_records: int, on_time: int, late_or_absent: int, total_ot_hours: float}
     * }
     */
    private function buildRegularizations(array $filters, ?array $dateRange, ?int $scopedUserId): array
    {
        $exportHeaders = [
            'Target Date',
            'Staff No',
            'Full Name',
            'Department',
            'Requested In',
            'Requested Out',
            'Status',
            'Reviewer',
            'Reviewed At',
        ];

        $query = AttendanceRegularization::query()
            ->with(['person.department', 'reviewer'])
            ->when($scopedUserId !== null, static function (Builder $q) use ($scopedUserId): void {
                $q->where('user_id', $scopedUserId);
            })
            ->when($dateRange !== null, static function (Builder $q) use ($dateRange): void {
                $q->whereBetween('target_date', [$dateRange[0]->toDateString(), $dateRange[1]->toDateString()]);
            })
            ->when(! empty($filters['status']), static function (Builder $q) use ($filters): void {
                $q->where('status', (string) $filters['status']);
            });

        $this->applyPersonSubFilters($query, $filters);

        $regularizations = $query
            ->orderByDesc('target_date')
            ->orderByDesc('id')
            ->get();

        $exportRows = [];
        $approvedCount = 0;
        $pendingCount = 0;

        foreach ($regularizations as $reg) {
            if ($reg->status === AttendanceRegularization::STATUS_APPROVED) {
                $approvedCount++;
            } elseif ($reg->status === AttendanceRegularization::STATUS_PENDING) {
                $pendingCount++;
            }

            $exportRows[] = [
                $reg->target_date ? $reg->target_date->format('d/m/Y') : '',
                (string) ($reg->person?->people_no ?? '-'),
                (string) ($reg->person?->fullname ?? '-'),
                (string) ($reg->person?->department?->name ?? '-'),
                $reg->requested_clock_in ? $reg->requested_clock_in->format('d/m/Y h:i:s A') : '',
                $reg->requested_clock_out ? $reg->requested_clock_out->format('d/m/Y h:i:s A') : '',
                (string) $reg->status,
                (string) ($reg->reviewer?->name ?? '-'),
                $reg->reviewed_at ? $reg->reviewed_at->format('d/m/Y h:i:s A') : '',
            ];
        }

        return $this->finalizePayload($exportHeaders, $exportRows, [
            'total_records' => count($exportRows),
            'on_time' => $approvedCount,
            'late_or_absent' => $pendingCount,
            'total_ot_hours' => 0.0,
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  array{0: Carbon, 1: Carbon}|null  $dateRange
     * @return array{
     *     heads: list<string>,
     *     rows: list<list<string|int|float>>,
     *     export_headers: list<string>,
     *     export_rows: list<list<string|int|float>>,
     *     kpis: array{total_records: int, on_time: int, late_or_absent: int, total_ot_hours: float}
     * }
     */
    private function buildDevices(array $filters, ?array $dateRange, ?int $scopedUserId): array
    {
        $exportHeaders = [
            'Device UID',
            'Name',
            'Type',
            'Location',
            'Status',
            'Last Heartbeat',
            'Total Punches',
            'Kiosk',
            'NFC/Mobile/Biometric Breakdown',
        ];

        $devices = Device::query()
            ->when($scopedUserId !== null, static function (Builder $q) use ($scopedUserId): void {
                $q->where('user_id', $scopedUserId);
            })
            ->orderBy('name')
            ->get();

        $deviceUids = $devices->pluck('device_uid')->filter()->values();
        $punchesByDevice = [];

        if ($deviceUids->isNotEmpty()) {
            $punchRows = Attendance::query()
                ->selectRaw('device_id, clock_method, COUNT(*) as total')
                ->whereIn('device_id', $deviceUids)
                ->when($dateRange !== null, static function (Builder $q) use ($dateRange): void {
                    $q->whereBetween('created_at', [
                        $dateRange[0]->toDateTimeString(),
                        $dateRange[1]->toDateTimeString(),
                    ]);
                })
                ->when(! empty($filters['clock_method']), static function (Builder $q) use ($filters): void {
                    $q->where('clock_method', (string) $filters['clock_method']);
                })
                ->groupBy('device_id', 'clock_method')
                ->get();

            foreach ($punchRows as $row) {
                $uid = (string) $row->device_id;
                $method = (string) ($row->clock_method ?? 'kiosk');
                $punchesByDevice[$uid][$method] = (int) $row->total;
            }
        }

        $exportRows = [];
        $onlineCount = 0;
        $offlineCount = 0;

        foreach ($devices as $device) {
            $isOnline = $device->isOnline();
            if ($isOnline) {
                $onlineCount++;
            } else {
                $offlineCount++;
            }

            $methods = $punchesByDevice[$device->device_uid] ?? [];
            $totalPunches = array_sum($methods);
            $kioskCount = (int) ($methods['kiosk'] ?? 0);
            $nfcCount = (int) ($methods['nfc_card'] ?? 0)
                + (int) ($methods['apple_nfc'] ?? 0)
                + (int) ($methods['android_nfc'] ?? 0);
            $mobileCount = (int) ($methods['mobile'] ?? 0);
            $bioCount = (int) ($methods['thumbprint'] ?? 0) + (int) ($methods['face'] ?? 0);

            $breakdown = sprintf('NFC: %d, Mobile: %d, Biometric: %d', $nfcCount, $mobileCount, $bioCount);

            $exportRows[] = [
                (string) $device->device_uid,
                (string) $device->name,
                (string) $device->type,
                (string) ($device->location ?? '-'),
                $isOnline ? 'Online' : 'Offline',
                $device->last_heartbeat_at ? $device->last_heartbeat_at->format('d/m/Y h:i:s A') : 'Never',
                $totalPunches,
                $kioskCount,
                $breakdown,
            ];
        }

        return $this->finalizePayload($exportHeaders, $exportRows, [
            'total_records' => count($exportRows),
            'on_time' => $onlineCount,
            'late_or_absent' => $offlineCount,
            'total_ot_hours' => 0.0,
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  array{0: Carbon, 1: Carbon}|null  $dateRange
     * @return Builder<Attendance>
     */
    private function attendanceQuery(array $filters, ?array $dateRange, ?int $scopedUserId): Builder
    {
        $query = Attendance::query()
            ->when($dateRange !== null, static function (Builder $q) use ($dateRange): void {
                $q->whereBetween('created_at', [
                    $dateRange[0]->toDateTimeString(),
                    $dateRange[1]->toDateTimeString(),
                ]);
            })
            ->when(! empty($filters['shift_id']), static function (Builder $q) use ($filters): void {
                $q->where('shift_id', (int) $filters['shift_id']);
            })
            ->when(! empty($filters['status']), static function (Builder $q) use ($filters): void {
                $q->where('status', (string) $filters['status']);
            })
            ->when(! empty($filters['clock_method']), static function (Builder $q) use ($filters): void {
                $q->where('clock_method', (string) $filters['clock_method']);
            });

        $hasOrgFilter = ! empty($filters['branch_id']) || ! empty($filters['department_id']) || ! empty($filters['unit_id']);

        if ($scopedUserId !== null || $hasOrgFilter) {
            $query->whereHas('person', static function (Builder $pq) use ($filters, $scopedUserId): void {
                if ($scopedUserId !== null) {
                    $pq->where('user_id', $scopedUserId);
                }
                if (! empty($filters['branch_id'])) {
                    $pq->where('branch_id', (int) $filters['branch_id']);
                }
                if (! empty($filters['department_id'])) {
                    $pq->where('department_id', (int) $filters['department_id']);
                }
                if (! empty($filters['unit_id'])) {
                    $pq->where('unit_id', (int) $filters['unit_id']);
                }
            });
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<People>
     */
    private function peopleQuery(array $filters, ?int $scopedUserId): Builder
    {
        return People::query()
            ->when($scopedUserId !== null, static function (Builder $q) use ($scopedUserId): void {
                $q->where('user_id', $scopedUserId);
            })
            ->when(! empty($filters['branch_id']), static function (Builder $q) use ($filters): void {
                $q->where('branch_id', (int) $filters['branch_id']);
            })
            ->when(! empty($filters['department_id']), static function (Builder $q) use ($filters): void {
                $q->where('department_id', (int) $filters['department_id']);
            })
            ->when(! empty($filters['unit_id']), static function (Builder $q) use ($filters): void {
                $q->where('unit_id', (int) $filters['unit_id']);
            });
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyPersonSubFilters(Builder $query, array $filters): void
    {
        $hasOrgFilter = ! empty($filters['branch_id']) || ! empty($filters['department_id']) || ! empty($filters['unit_id']);
        if (! $hasOrgFilter) {
            return;
        }

        $query->whereHas('person', static function (Builder $pq) use ($filters): void {
            if (! empty($filters['branch_id'])) {
                $pq->where('branch_id', (int) $filters['branch_id']);
            }
            if (! empty($filters['department_id'])) {
                $pq->where('department_id', (int) $filters['department_id']);
            }
            if (! empty($filters['unit_id'])) {
                $pq->where('unit_id', (int) $filters['unit_id']);
            }
        });
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{0: Carbon, 1: Carbon}|null
     */
    private function resolveDateRange(array $filters): ?array
    {
        $filter = (string) ($filters['filter'] ?? 'All');
        $now = Carbon::now();

        if ($filter === 'Today') {
            return [$now->copy()->startOfDay(), $now->copy()->endOfDay()];
        }

        if ($filter === 'ThisMonth') {
            return [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()];
        }

        if ($filter === 'Custom' && ! empty($filters['fromDate']) && ! empty($filters['toDate'])) {
            return [
                Carbon::parse((string) $filters['fromDate'])->startOfDay(),
                Carbon::parse((string) $filters['toDate'])->endOfDay(),
            ];
        }

        return null;
    }

    /**
     * @param  list<string>  $exportHeaders
     * @param  list<list<string|int|float>>  $exportRows
     * @param  array{total_records: int, on_time: int, late_or_absent: int, total_ot_hours: float}  $kpis
     * @return array{
     *     heads: list<string>,
     *     rows: list<list<string|int|float>>,
     *     export_headers: list<string>,
     *     export_rows: list<list<string|int|float>>,
     *     kpis: array{total_records: int, on_time: int, late_or_absent: int, total_ot_hours: float}
     * }
     */
    private function finalizePayload(array $exportHeaders, array $exportRows, array $kpis): array
    {
        $heads = array_merge(['#'], $exportHeaders);
        $rows = [];

        foreach ($exportRows as $index => $row) {
            $escaped = array_map(
                static fn (string|int|float $cell): string|int|float => is_string($cell) ? e($cell) : $cell,
                $row
            );
            $rows[] = array_merge([$index + 1], $escaped);
        }

        return [
            'heads' => $heads,
            'rows' => $rows,
            'export_headers' => $exportHeaders,
            'export_rows' => $exportRows,
            'kpis' => $kpis,
        ];
    }
}
