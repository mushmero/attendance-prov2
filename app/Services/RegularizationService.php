<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Attendance;
use App\Models\AttendanceRegularization;
use App\Models\People;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;

class RegularizationService
{
    public function __construct(
        private readonly ShiftResolverService $shiftResolver,
        private readonly TimeCalculationService $timeCalculation,
    ) {}

    /**
     * Submit a new attendance regularization request.
     */
    public function submit(
        People $person,
        Carbon $targetDate,
        ?Carbon $requestedClockIn,
        ?Carbon $requestedClockOut,
        string $reason,
        ?Attendance $attendance = null,
        ?string $attachmentPath = null,
        ?int $userId = null,
    ): AttendanceRegularization {
        if ($requestedClockIn === null && $requestedClockOut === null) {
            throw new DomainException('At least one of requested clock-in or clock-out must be provided.');
        }

        if ($requestedClockIn !== null && $requestedClockOut !== null && $requestedClockOut->lte($requestedClockIn)) {
            throw new DomainException('Requested clock-out must be after requested clock-in.');
        }

        return AttendanceRegularization::create([
            'attendance_id' => $attendance?->id,
            'people_id' => $person->id,
            'target_date' => $targetDate->toDateString(),
            'requested_clock_in' => $requestedClockIn,
            'requested_clock_out' => $requestedClockOut,
            'reason' => $reason,
            'attachment_path' => $attachmentPath,
            'status' => AttendanceRegularization::STATUS_PENDING,
            'user_id' => $userId ?? $person->user_id,
        ]);
    }

    /**
     * Atomically approve a pending regularization, create/update Attendance, and recalculate shift metrics.
     */
    public function approve(AttendanceRegularization $regularization, User $reviewer, ?string $notes = null): AttendanceRegularization
    {
        return DB::transaction(function () use ($regularization, $reviewer, $notes): AttendanceRegularization {
            /** @var AttendanceRegularization $locked */
            $locked = AttendanceRegularization::query()
                ->with(['person', 'attendance'])
                ->lockForUpdate()
                ->findOrFail($regularization->id);

            if ($locked->status !== AttendanceRegularization::STATUS_PENDING) {
                throw new DomainException('Only pending regularizations can be approved.');
            }

            $person = $locked->person;
            $targetDate = $locked->target_date->copy()->startOfDay();
            $dateStr = $targetDate->toDateString();

            $attendance = $locked->attendance;
            if ($attendance === null) {
                $attendance = Attendance::query()
                    ->where('people_no', $person->people_no)
                    ->where(function ($query) use ($dateStr): void {
                        $query->whereDate('clock_in', $dateStr)
                            ->orWhereDate('scheduled_in', $dateStr);
                    })
                    ->first();
            }

            if ($attendance === null) {
                $attendance = new Attendance([
                    'people_no' => $person->people_no,
                ]);
            }

            $clockIn = $locked->requested_clock_in ?? $attendance->clock_in;
            $clockOut = $locked->requested_clock_out ?? $attendance->clock_out;

            if ($clockIn !== null && $clockOut !== null && $clockOut->lte($clockIn)) {
                throw new DomainException('Clock out time must be after clock in time.');
            }

            $shift = $this->shiftResolver->resolveForPerson($person, $targetDate);
            $isHoliday = $this->shiftResolver->isHoliday($targetDate, $person);

            $attendance->clock_in = $clockIn;
            $attendance->clock_out = $clockOut;
            $attendance->is_holiday = $isHoliday;

            if ($shift !== null) {
                $window = $this->timeCalculation->scheduledWindow($shift, $targetDate);
                $attendance->shift_id = $shift->id;
                $attendance->scheduled_in = $window['scheduled_in'];
                $attendance->scheduled_out = $window['scheduled_out'];

                if ($clockIn !== null) {
                    $inMetrics = $this->timeCalculation->calculateClockInMetrics($shift, $clockIn, $isHoliday, $targetDate);
                    $attendance->late_minutes = $inMetrics['late_minutes'];
                    $attendance->status = $inMetrics['status'];
                } elseif ($clockOut !== null) {
                    $attendance->late_minutes = 0;
                    $attendance->status = $isHoliday ? 'Holiday' : 'Incomplete';
                }

                if ($clockIn !== null && $clockOut !== null) {
                    $outMetrics = $this->timeCalculation->calculateClockOutMetrics(
                        $shift,
                        $clockIn,
                        $clockOut,
                        $window['scheduled_out']
                    );
                    $attendance->early_leave_minutes = $outMetrics['early_leave_minutes'];
                    $attendance->worked_minutes = $outMetrics['worked_minutes'];
                    $attendance->overtime_minutes = $outMetrics['overtime_minutes'];
                } else {
                    $attendance->early_leave_minutes = 0;
                    $attendance->worked_minutes = 0;
                    $attendance->overtime_minutes = 0;
                }
            } else {
                $attendance->shift_id = null;
                $attendance->scheduled_in = $targetDate->copy()->startOfDay();
                $attendance->scheduled_out = null;
                $attendance->late_minutes = 0;
                $attendance->early_leave_minutes = 0;
                $attendance->overtime_minutes = 0;
                $attendance->worked_minutes = ($clockIn !== null && $clockOut !== null && $clockOut->gt($clockIn))
                    ? (int) $clockIn->diffInMinutes($clockOut)
                    : 0;
                $attendance->status = $isHoliday ? 'Holiday' : 'Normal';
            }

            if ($attendance->status === null || $attendance->status === '') {
                $attendance->status = $isHoliday ? 'Holiday' : 'Normal';
            }

            $attendance->save();

            $locked->update([
                'attendance_id' => $attendance->id,
                'status' => AttendanceRegularization::STATUS_APPROVED,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => Carbon::now(),
                'review_notes' => $notes,
            ]);

            return $locked->fresh(['person', 'attendance', 'reviewer']);
        });
    }

    /**
     * Reject a pending regularization request.
     */
    public function reject(AttendanceRegularization $regularization, User $reviewer, ?string $notes = null): AttendanceRegularization
    {
        return DB::transaction(function () use ($regularization, $reviewer, $notes): AttendanceRegularization {
            /** @var AttendanceRegularization $locked */
            $locked = AttendanceRegularization::query()->lockForUpdate()->findOrFail($regularization->id);

            if ($locked->status !== AttendanceRegularization::STATUS_PENDING) {
                throw new DomainException('Only pending regularizations can be rejected.');
            }

            $locked->update([
                'status' => AttendanceRegularization::STATUS_REJECTED,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => Carbon::now(),
                'review_notes' => $notes,
            ]);

            return $locked->fresh(['person', 'attendance', 'reviewer']);
        });
    }
}
