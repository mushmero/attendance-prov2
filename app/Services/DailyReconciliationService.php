<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\People;
use Carbon\Carbon;

class DailyReconciliationService
{
    public function __construct(
        private readonly ShiftResolverService $shiftResolver,
        private readonly TimeCalculationService $timeCalculation,
    ) {}

    /**
     * Reconcile open punches and missing attendance records for a given date.
     *
     * @return array{incomplete: int, on_leave: int, absent: int, skipped_holiday: int, skipped_non_workday: int}
     */
    public function reconcile(?Carbon $date = null): array
    {
        $targetDate = ($date ?? Carbon::today())->copy()->startOfDay();
        $dateStr = $targetDate->toDateString();
        $now = Carbon::now();

        $summary = [
            'incomplete' => 0,
            'on_leave' => 0,
            'absent' => 0,
            'skipped_holiday' => 0,
            'skipped_non_workday' => 0,
        ];

        $openPunches = Attendance::query()
            ->whereNull('clock_out')
            ->whereNotNull('clock_in')
            ->whereNotIn('status', ['Incomplete', 'Absent', 'On Leave', 'Holiday'])
            ->whereDate('clock_in', '<=', $dateStr)
            ->get();

        foreach ($openPunches as $punch) {
            $isPastWindow = $punch->scheduled_out !== null
                ? $now->gt($punch->scheduled_out)
                : $punch->clock_in->diffInHours($now) >= 16;

            if ($isPastWindow) {
                $punch->update(['status' => 'Incomplete']);
                $summary['incomplete']++;
            }
        }

        $people = People::query()->get();

        foreach ($people as $person) {
            if (! $person->isActiveForClock()) {
                continue;
            }

            $shift = $this->shiftResolver->resolveForPerson($person, $targetDate);

            if ($shift === null) {
                continue;
            }

            if (! $this->shiftResolver->isWorkDay($shift, $targetDate)) {
                $summary['skipped_non_workday']++;

                continue;
            }

            if ($this->shiftResolver->isHoliday($targetDate, $person)) {
                $summary['skipped_holiday']++;

                continue;
            }

            $existingAttendance = Attendance::query()
                ->where('people_no', $person->people_no)
                ->where(function ($query) use ($dateStr): void {
                    $query->whereDate('clock_in', $dateStr)
                        ->orWhereDate('scheduled_in', $dateStr);
                })
                ->exists();

            if ($existingAttendance) {
                continue;
            }

            $window = $this->timeCalculation->scheduledWindow($shift, $targetDate);

            $onApprovedLeave = LeaveRequest::query()
                ->where('people_id', $person->id)
                ->where('status', LeaveRequest::STATUS_APPROVED)
                ->whereDate('start_date', '<=', $dateStr)
                ->whereDate('end_date', '>=', $dateStr)
                ->exists();

            Attendance::create([
                'people_no' => $person->people_no,
                'shift_id' => $shift->id,
                'scheduled_in' => $window['scheduled_in'],
                'scheduled_out' => $window['scheduled_out'],
                'clock_in' => null,
                'clock_out' => null,
                'status' => $onApprovedLeave ? 'On Leave' : 'Absent',
            ]);

            if ($onApprovedLeave) {
                $summary['on_leave']++;
            } else {
                $summary['absent']++;
            }
        }

        return $summary;
    }
}
