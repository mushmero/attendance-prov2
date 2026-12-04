<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AppSetting;
use App\Models\Attendance;
use App\Models\People;
use Carbon\Carbon;
use Illuminate\Support\Str;

class AttendanceClockService
{
    public function __construct(
        private readonly ShiftResolverService $shiftResolver,
        private readonly TimeCalculationService $timeCalculator,
    ) {}

    /**
     * Record a clock-in for the given staff number.
     *
     * @return array{status: 'success'|'warning'|'error', message: string, attendance?: Attendance}
     */
    public function clockIn(string $peopleNo, string $clockMethod = 'kiosk', ?string $deviceId = null): array
    {
        $peopleNo = Str::upper(trim($peopleNo));
        $person = $peopleNo !== '' ? People::where('people_no', $peopleNo)->first() : null;

        if ($person === null) {
            return [
                'status' => 'error',
                'message' => 'Unable to find staff. Please refer to management',
            ];
        }

        $timezone = (string) config('app.timezone', 'UTC');
        $now = Carbon::now($timezone);
        $shift = $this->shiftResolver->resolveForPerson($person, $now);

        if ($shift !== null) {
            $anchorDate = $now->copy();
            if ($shift->is_overnight && $now->format('H:i:s') < (string) $shift->end_time) {
                $anchorDate->subDay();
                $shift = $this->shiftResolver->resolveForPerson($person, $anchorDate) ?? $shift;
            }

            $isHoliday = $this->shiftResolver->isHoliday($anchorDate, $person);
            $metrics = $this->timeCalculator->calculateClockInMetrics($shift, $now, $isHoliday, $anchorDate);

            $alreadyClockedIn = Attendance::where('people_no', $peopleNo)
                ->where(static function ($query) use ($metrics): void {
                    $query->where('scheduled_in', $metrics['scheduled_in']->toDateTimeString())
                        ->orWhereBetween('clock_in', [
                            $metrics['scheduled_in']->copy()->subHours(4)->toDateTimeString(),
                            $metrics['scheduled_out']->toDateTimeString(),
                        ]);
                })
                ->exists();

            if ($alreadyClockedIn) {
                return [
                    'status' => 'warning',
                    'message' => 'You already clocked in.',
                ];
            }

            $attendance = Attendance::create([
                'people_no' => $peopleNo,
                'shift_id' => $shift->id,
                'scheduled_in' => $metrics['scheduled_in']->toDateTimeString(),
                'scheduled_out' => $metrics['scheduled_out']->toDateTimeString(),
                'clock_in' => $now->toDateTimeString(),
                'status' => $metrics['status'],
                'late_minutes' => $metrics['late_minutes'],
                'is_holiday' => $metrics['is_holiday'],
                'clock_method' => $clockMethod,
                'device_id' => $deviceId,
            ]);

            return [
                'status' => 'success',
                'message' => 'Clock in succesfull.',
                'attendance' => $attendance,
            ];
        }

        $startOfDay = $now->copy()->startOfDay()->toDateTimeString();
        $endOfDay = $now->copy()->endOfDay()->toDateTimeString();

        $alreadyClockedIn = Attendance::where('people_no', $peopleNo)
            ->whereBetween('clock_in', [$startOfDay, $endOfDay])
            ->exists();

        if ($alreadyClockedIn) {
            return [
                'status' => 'warning',
                'message' => 'You already clocked in.',
            ];
        }

        // Backwards-compatible fallback when no active Shift exists in DB.
        $timeLimit = $this->resolveClockInTimeLimit();
        if ($timeLimit === null) {
            return [
                'status' => 'error',
                'message' => 'Unable to clock in. Please contact administrator',
            ];
        }

        $limitDateTime = Carbon::parse($now->toDateString().' '.$timeLimit, $timezone);
        $status = $now->lt($limitDateTime) ? 'Normal' : 'Late';

        $attendance = Attendance::create([
            'people_no' => $peopleNo,
            'clock_in' => $now->toDateTimeString(),
            'status' => $status,
            'clock_method' => $clockMethod,
            'device_id' => $deviceId,
        ]);

        return [
            'status' => 'success',
            'message' => 'Clock in succesfull.',
            'attendance' => $attendance,
        ];
    }

    /**
     * Record a clock-out for today's open attendance record or an open overnight punch within 24h.
     *
     * @return array{status: 'success'|'warning'|'error', message: string, attendance?: Attendance}
     */
    public function clockOut(string $peopleNo): array
    {
        $peopleNo = Str::upper(trim($peopleNo));
        if ($peopleNo === '' || ! People::where('people_no', $peopleNo)->exists()) {
            return [
                'status' => 'error',
                'message' => 'Unable to find staff. Please refer to management',
            ];
        }

        $timezone = (string) config('app.timezone', 'UTC');
        $now = Carbon::now($timezone);
        $startOfDay = $now->copy()->startOfDay()->toDateTimeString();
        $endOfDay = $now->copy()->endOfDay()->toDateTimeString();
        $overnightWindowStart = $now->copy()->subHours(24)->toDateTimeString();

        $openRecord = Attendance::query()
            ->with('shift')
            ->where('people_no', $peopleNo)
            ->whereNull('clock_out')
            ->where('clock_in', '>=', $overnightWindowStart)
            ->orderByDesc('clock_in')
            ->first();

        if ($openRecord === null) {
            $alreadyClosedToday = Attendance::query()
                ->where('people_no', $peopleNo)
                ->whereBetween('clock_in', [$startOfDay, $endOfDay])
                ->whereNotNull('clock_out')
                ->exists();

            if ($alreadyClosedToday) {
                return [
                    'status' => 'warning',
                    'message' => 'You already clocked out',
                ];
            }

            return [
                'status' => 'error',
                'message' => 'You are not clock in',
            ];
        }

        $updatePayload = [
            'clock_out' => $now->toDateTimeString(),
        ];

        if ($openRecord->shift !== null) {
            $clockIn = Carbon::parse($openRecord->clock_in, $timezone);
            $scheduledOut = $openRecord->scheduled_out !== null
                ? Carbon::parse($openRecord->scheduled_out, $timezone)
                : $this->timeCalculator->scheduledWindow($openRecord->shift, $clockIn)['scheduled_out'];

            $metrics = $this->timeCalculator->calculateClockOutMetrics(
                $openRecord->shift,
                $clockIn,
                $now,
                $scheduledOut
            );

            $updatePayload['early_leave_minutes'] = $metrics['early_leave_minutes'];
            $updatePayload['worked_minutes'] = $metrics['worked_minutes'];
            $updatePayload['overtime_minutes'] = $metrics['overtime_minutes'];
        }

        Attendance::where('id', $openRecord->id)
            ->whereNull('clock_out')
            ->update($updatePayload);

        return [
            'status' => 'success',
            'message' => 'Clock out succesfull.',
            'attendance' => $openRecord->fresh(),
        ];
    }

    private function resolveClockInTimeLimit(): ?string
    {
        $setting = AppSetting::where('parameter', 'clock_in_time_limit')->first();
        $dbValue = is_string($setting?->value) ? trim($setting->value) : '';

        if ($dbValue !== '') {
            return $dbValue;
        }

        $configValue = config('attendance.clock_in_time_limit');

        return is_string($configValue) && trim($configValue) !== '' ? trim($configValue) : null;
    }
}
