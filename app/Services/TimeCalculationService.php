<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Shift;
use Carbon\Carbon;

class TimeCalculationService
{
    /**
     * Compute the scheduled clock-in and clock-out window for a shift anchored on a date.
     *
     * @return array{scheduled_in: Carbon, scheduled_out: Carbon}
     */
    public function scheduledWindow(Shift $shift, Carbon $anchorDate): array
    {
        $timezone = $anchorDate->getTimezone();
        $dateString = $anchorDate->toDateString();

        $scheduledIn = Carbon::parse($dateString.' '.$shift->start_time, $timezone);
        $scheduledOut = Carbon::parse($dateString.' '.$shift->end_time, $timezone);

        if ($shift->is_overnight || $scheduledOut->lte($scheduledIn)) {
            $scheduledOut->addDay();
        }

        return [
            'scheduled_in' => $scheduledIn,
            'scheduled_out' => $scheduledOut,
        ];
    }

    /**
     * Calculate late minutes respecting the shift grace period.
     */
    public function calculateLateMinutes(Carbon $clockIn, Carbon $scheduledIn, int $graceMinutes): int
    {
        $graceLimit = $scheduledIn->copy()->addMinutes(max(0, $graceMinutes));

        if ($clockIn->lte($graceLimit)) {
            return 0;
        }

        return (int) $scheduledIn->diffInMinutes($clockIn);
    }

    /**
     * Calculate early-leave minutes respecting the early-leave grace period.
     */
    public function calculateEarlyLeaveMinutes(Carbon $clockOut, Carbon $scheduledOut, int $earlyLeaveGraceMinutes): int
    {
        $graceFloor = $scheduledOut->copy()->subMinutes(max(0, $earlyLeaveGraceMinutes));

        if ($clockOut->gte($graceFloor)) {
            return 0;
        }

        return (int) $clockOut->diffInMinutes($scheduledOut);
    }

    /**
     * Calculate net worked minutes (after break deduction) and overtime minutes.
     *
     * @return array{worked_minutes: int, overtime_minutes: int}
     */
    public function calculateWorkedAndOvertimeMinutes(Carbon $clockIn, Carbon $clockOut, Shift $shift): array
    {
        if ($clockOut->lte($clockIn)) {
            return [
                'worked_minutes' => 0,
                'overtime_minutes' => 0,
            ];
        }

        $grossMinutes = (int) $clockIn->diffInMinutes($clockOut);
        $breakMinutes = max(0, (int) $shift->break_minutes);
        $breakDeduction = ($breakMinutes > 0 && $grossMinutes > $breakMinutes) ? $breakMinutes : 0;

        $workedMinutes = max(0, $grossMinutes - $breakDeduction);
        $threshold = max(0, (int) $shift->overtime_threshold_minutes);
        $overtimeMinutes = $workedMinutes > $threshold ? ($workedMinutes - $threshold) : 0;

        return [
            'worked_minutes' => $workedMinutes,
            'overtime_minutes' => $overtimeMinutes,
        ];
    }

    /**
     * Compute all clock-in metrics and attendance status for a shift punch.
     *
     * @return array{scheduled_in: Carbon, scheduled_out: Carbon, late_minutes: int, status: string, is_holiday: bool}
     */
    public function calculateClockInMetrics(Shift $shift, Carbon $clockIn, bool $isHoliday = false, ?Carbon $anchorDate = null): array
    {
        $window = $this->scheduledWindow($shift, $anchorDate ?? $clockIn);
        $lateMinutes = $this->calculateLateMinutes($clockIn, $window['scheduled_in'], (int) $shift->grace_minutes);

        if ($isHoliday) {
            $status = 'Holiday';
        } elseif ($lateMinutes > 0) {
            $status = 'Late';
        } else {
            $status = 'Normal';
        }

        return [
            'scheduled_in' => $window['scheduled_in'],
            'scheduled_out' => $window['scheduled_out'],
            'late_minutes' => $lateMinutes,
            'status' => $status,
            'is_holiday' => $isHoliday,
        ];
    }

    /**
     * Compute all clock-out metrics for a shift punch.
     *
     * @return array{early_leave_minutes: int, worked_minutes: int, overtime_minutes: int}
     */
    public function calculateClockOutMetrics(Shift $shift, Carbon $clockIn, Carbon $clockOut, Carbon $scheduledOut): array
    {
        $earlyLeaveMinutes = $this->calculateEarlyLeaveMinutes(
            $clockOut,
            $scheduledOut,
            (int) $shift->early_leave_grace_minutes
        );

        $workedAndOt = $this->calculateWorkedAndOvertimeMinutes($clockIn, $clockOut, $shift);

        return [
            'early_leave_minutes' => $earlyLeaveMinutes,
            'worked_minutes' => $workedAndOt['worked_minutes'],
            'overtime_minutes' => $workedAndOt['overtime_minutes'],
        ];
    }
}
