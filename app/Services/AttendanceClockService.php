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
    /**
     * Record a clock-in for the given staff number.
     *
     * @return array{status: 'success'|'warning'|'error', message: string, attendance?: Attendance}
     */
    public function clockIn(string $peopleNo, string $clockMethod = 'kiosk', ?string $deviceId = null): array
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

        $alreadyClockedIn = Attendance::where('people_no', $peopleNo)
            ->whereBetween('clock_in', [$startOfDay, $endOfDay])
            ->exists();

        if ($alreadyClockedIn) {
            return [
                'status' => 'warning',
                'message' => 'You already clocked in.',
            ];
        }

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
     * Record a clock-out for today's open attendance record only.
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

        $todayRecord = Attendance::where('people_no', $peopleNo)
            ->whereBetween('clock_in', [$startOfDay, $endOfDay])
            ->first();

        if (! $todayRecord) {
            return [
                'status' => 'error',
                'message' => 'You are not clock in',
            ];
        }

        if ($todayRecord->clock_out !== null) {
            return [
                'status' => 'warning',
                'message' => 'You already clocked out',
            ];
        }

        Attendance::where('id', $todayRecord->id)
            ->whereNull('clock_out')
            ->update([
                'clock_out' => $now->toDateTimeString(),
            ]);

        return [
            'status' => 'success',
            'message' => 'Clock out succesfull.',
            'attendance' => $todayRecord->fresh(),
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
