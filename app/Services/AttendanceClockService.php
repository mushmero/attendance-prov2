<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AppSetting;
use App\Models\Attendance;
use App\Models\People;
use App\Notifications\LateArrivalAlertNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AttendanceClockService
{
    public function __construct(
        private readonly ShiftResolverService $shiftResolver,
        private readonly TimeCalculationService $timeCalculator,
        private readonly TimezonePresenter $timezonePresenter,
    ) {}

    /**
     * Record a clock-in for the given staff number.
     *
     * @return array{status: 'success'|'warning'|'error', message: string, attendance?: Attendance}
     */
    public function clockIn(string $peopleNo, string $clockMethod = 'kiosk', ?string $deviceId = null): array
    {
        return $this->performClockIn($peopleNo, $clockMethod, $deviceId);
    }

    /**
     * Record a clock-out for today's open attendance record or an open overnight punch within 24h.
     *
     * @return array{status: 'success'|'warning'|'error', message: string, attendance?: Attendance}
     */
    public function clockOut(string $peopleNo): array
    {
        return $this->performClockOut($peopleNo);
    }

    /**
     * Record a hardware device punch with idempotency, offline timestamp, and GPS/metadata support.
     *
     * @param  array<string, mixed>|null  $metadata
     * @return array{status: 'success'|'warning'|'error', message: string, idempotent: bool, action?: 'in'|'out', attendance?: Attendance}
     */
    public function punchFromDevice(
        string $peopleNo,
        string $action = 'auto',
        string $clockMethod = 'kiosk',
        ?string $deviceId = null,
        ?Carbon $punchedAt = null,
        ?string $idempotencyKey = null,
        ?float $latitude = null,
        ?float $longitude = null,
        ?array $metadata = null,
    ): array {
        return $this->punch(
            peopleNo: $peopleNo,
            action: $action,
            clockMethod: $clockMethod,
            deviceId: $deviceId,
            punchedAt: $punchedAt,
            idempotencyKey: $idempotencyKey,
            latitude: $latitude,
            longitude: $longitude,
            metadata: $metadata,
        );
    }

    /**
     * Record a mobile app punch with idempotency, GPS coordinates, and metadata support.
     *
     * @param  array<string, mixed>|null  $metadata
     * @return array{status: 'success'|'warning'|'error', message: string, idempotent: bool, action?: 'in'|'out', attendance?: Attendance}
     */
    public function punchFromMobile(
        string $peopleNo,
        string $action = 'auto',
        ?string $deviceId = null,
        ?Carbon $punchedAt = null,
        ?string $idempotencyKey = null,
        ?float $latitude = null,
        ?float $longitude = null,
        ?array $metadata = null,
    ): array {
        return $this->punch(
            peopleNo: $peopleNo,
            action: $action,
            clockMethod: 'mobile',
            deviceId: $deviceId,
            punchedAt: $punchedAt,
            idempotencyKey: $idempotencyKey,
            latitude: $latitude,
            longitude: $longitude,
            metadata: $metadata,
        );
    }

    /**
     * Unified idempotent punch handler supporting 'in', 'out', and 'auto' actions.
     *
     * @param  array<string, mixed>|null  $metadata
     * @return array{status: 'success'|'warning'|'error', message: string, idempotent: bool, action?: 'in'|'out', attendance?: Attendance}
     */
    public function punch(
        string $peopleNo,
        string $action = 'auto',
        string $clockMethod = 'kiosk',
        ?string $deviceId = null,
        ?Carbon $punchedAt = null,
        ?string $idempotencyKey = null,
        ?float $latitude = null,
        ?float $longitude = null,
        ?array $metadata = null,
    ): array {
        $normalizedPeopleNo = Str::upper(trim($peopleNo));
        $normalizedKey = $idempotencyKey !== null && trim($idempotencyKey) !== ''
            ? trim($idempotencyKey)
            : null;

        if ($normalizedKey !== null) {
            $existing = $this->findIdempotentAttendance($normalizedKey);
            if ($existing !== null) {
                if ($normalizedPeopleNo !== '' && $existing->people_no !== $normalizedPeopleNo) {
                    return [
                        'status' => 'error',
                        'message' => 'Idempotency key has already been used for another staff member.',
                        'idempotent' => false,
                    ];
                }

                $matchedClockOutKey = is_array($existing->metadata)
                    && ($existing->metadata['clock_out_idempotency_key'] ?? null) === $normalizedKey;

                return [
                    'status' => 'success',
                    'message' => 'Idempotent replay.',
                    'idempotent' => true,
                    'action' => $matchedClockOutKey ? 'out' : 'in',
                    'attendance' => $existing,
                ];
            }
        }

        $timezone = (string) config('app.timezone', 'UTC');
        $effectiveNow = $punchedAt !== null
            ? $punchedAt->copy()->setTimezone($timezone)
            : Carbon::now($timezone);

        $resolvedAction = strtolower(trim($action));
        if ($resolvedAction === 'auto') {
            $hasOpenPunch = $normalizedPeopleNo !== '' && $this->findOpenRecord($normalizedPeopleNo, $effectiveNow) !== null;
            $resolvedAction = $hasOpenPunch ? 'out' : 'in';
        }

        if ($resolvedAction === 'out') {
            $result = $this->performClockOut(
                peopleNo: $peopleNo,
                punchedAt: $effectiveNow,
                idempotencyKey: $normalizedKey,
                latitude: $latitude,
                longitude: $longitude,
                metadata: $metadata,
            );
            $result['idempotent'] = false;
            $result['action'] = 'out';

            return $result;
        }

        if ($resolvedAction !== 'in') {
            return [
                'status' => 'error',
                'message' => 'Invalid punch action.',
                'idempotent' => false,
            ];
        }

        $result = $this->performClockIn(
            peopleNo: $peopleNo,
            clockMethod: $clockMethod,
            deviceId: $deviceId,
            punchedAt: $effectiveNow,
            idempotencyKey: $normalizedKey,
            latitude: $latitude,
            longitude: $longitude,
            metadata: $metadata,
        );
        $result['idempotent'] = false;
        $result['action'] = 'in';

        return $result;
    }

    /**
     * @param  array<string, mixed>|null  $metadata
     * @return array{status: 'success'|'warning'|'error', message: string, attendance?: Attendance}
     */
    private function performClockIn(
        string $peopleNo,
        string $clockMethod = 'kiosk',
        ?string $deviceId = null,
        ?Carbon $punchedAt = null,
        ?string $idempotencyKey = null,
        ?float $latitude = null,
        ?float $longitude = null,
        ?array $metadata = null,
    ): array {
        $peopleNo = Str::upper(trim($peopleNo));
        $person = $peopleNo !== ''
            ? People::with(['branch', 'supervisor.accountUser', 'user'])
                ->where('people_no', $peopleNo)
                ->first()
            : null;

        if ($person === null) {
            return [
                'status' => 'error',
                'message' => 'Unable to find staff. Please refer to management',
            ];
        }

        if (! $person->isActiveForClock()) {
            return [
                'status' => 'error',
                'message' => 'Staff account is not active for clock-in.',
            ];
        }

        $storageTimezone = (string) config('app.timezone', 'UTC');
        $evalTimezone = $this->timezonePresenter->resolveTimezone($person);
        $now = $punchedAt !== null
            ? $punchedAt->copy()->setTimezone($evalTimezone)
            : Carbon::now($evalTimezone);
        $shift = $this->shiftResolver->resolveForPerson($person, $now);

        if ($shift !== null) {
            $anchorDate = $now->copy();
            if ($shift->is_overnight && $now->format('H:i:s') < (string) $shift->end_time) {
                $anchorDate->subDay();
                $shift = $this->shiftResolver->resolveForPerson($person, $anchorDate) ?? $shift;
            }

            $isHoliday = $this->shiftResolver->isHoliday($anchorDate, $person);
            $metrics = $this->timeCalculator->calculateClockInMetrics($shift, $now, $isHoliday, $anchorDate);

            $scheduledInStorage = $metrics['scheduled_in']->copy()->setTimezone($storageTimezone)->toDateTimeString();
            $scheduledOutStorage = $metrics['scheduled_out']->copy()->setTimezone($storageTimezone)->toDateTimeString();
            $windowStartStorage = $metrics['scheduled_in']->copy()->subHours(4)->setTimezone($storageTimezone)->toDateTimeString();
            $clockInStorage = $now->copy()->setTimezone($storageTimezone)->toDateTimeString();

            $alreadyClockedIn = Attendance::where('people_no', $peopleNo)
                ->where(static function ($query) use ($scheduledInStorage, $windowStartStorage, $scheduledOutStorage): void {
                    $query->where('scheduled_in', $scheduledInStorage)
                        ->orWhereBetween('clock_in', [$windowStartStorage, $scheduledOutStorage]);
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
                'scheduled_in' => $scheduledInStorage,
                'scheduled_out' => $scheduledOutStorage,
                'clock_in' => $clockInStorage,
                'status' => $metrics['status'],
                'late_minutes' => $metrics['late_minutes'],
                'is_holiday' => $metrics['is_holiday'],
                'clock_method' => $clockMethod,
                'device_id' => $deviceId,
                'idempotency_key' => $idempotencyKey,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'metadata' => $metadata,
            ]);

            if ($attendance->status === 'Late') {
                $this->dispatchLateArrivalNotification($person, $attendance);
            }

            return [
                'status' => 'success',
                'message' => 'Clock in succesfull.',
                'attendance' => $attendance,
            ];
        }

        $startOfDay = $now->copy()->startOfDay()->setTimezone($storageTimezone)->toDateTimeString();
        $endOfDay = $now->copy()->endOfDay()->setTimezone($storageTimezone)->toDateTimeString();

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

        $limitDateTime = Carbon::parse($now->toDateString().' '.$timeLimit, $evalTimezone);
        $status = $now->lt($limitDateTime) ? 'Normal' : 'Late';

        $attendance = Attendance::create([
            'people_no' => $peopleNo,
            'clock_in' => $now->copy()->setTimezone($storageTimezone)->toDateTimeString(),
            'status' => $status,
            'clock_method' => $clockMethod,
            'device_id' => $deviceId,
            'idempotency_key' => $idempotencyKey,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'metadata' => $metadata,
        ]);

        if ($attendance->status === 'Late') {
            $this->dispatchLateArrivalNotification($person, $attendance);
        }

        return [
            'status' => 'success',
            'message' => 'Clock in succesfull.',
            'attendance' => $attendance,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $metadata
     * @return array{status: 'success'|'warning'|'error', message: string, attendance?: Attendance}
     */
    private function performClockOut(
        string $peopleNo,
        ?Carbon $punchedAt = null,
        ?string $idempotencyKey = null,
        ?float $latitude = null,
        ?float $longitude = null,
        ?array $metadata = null,
    ): array {
        $peopleNo = Str::upper(trim($peopleNo));
        $person = $peopleNo !== '' ? People::with('branch')->where('people_no', $peopleNo)->first() : null;
        if ($person === null) {
            return [
                'status' => 'error',
                'message' => 'Unable to find staff. Please refer to management',
            ];
        }

        $storageTimezone = (string) config('app.timezone', 'UTC');
        $evalTimezone = $this->timezonePresenter->resolveTimezone($person);

        $now = $punchedAt !== null
            ? $punchedAt->copy()->setTimezone($storageTimezone)
            : Carbon::now($storageTimezone);
        $localNow = $now->copy()->setTimezone($evalTimezone);
        $startOfDay = $localNow->copy()->startOfDay()->setTimezone($storageTimezone)->toDateTimeString();
        $endOfDay = $localNow->copy()->endOfDay()->setTimezone($storageTimezone)->toDateTimeString();

        $openRecord = $this->findOpenRecord($peopleNo, $now);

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

        $clockIn = Carbon::parse($openRecord->clock_in, $storageTimezone);
        if ($now->lte($clockIn)) {
            return [
                'status' => 'error',
                'message' => 'Clock out time must be after clock in time.',
            ];
        }

        $updatePayload = [
            'clock_out' => $now->toDateTimeString(),
        ];

        if ($openRecord->shift !== null) {
            $scheduledOut = $openRecord->scheduled_out !== null
                ? Carbon::parse($openRecord->scheduled_out, $storageTimezone)
                : $this->timeCalculator->scheduledWindow(
                    $openRecord->shift,
                    $clockIn->copy()->setTimezone($evalTimezone)
                )['scheduled_out']->copy()->setTimezone($storageTimezone);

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

        if ($latitude !== null && $openRecord->latitude === null) {
            $updatePayload['latitude'] = $latitude;
        }

        if ($longitude !== null && $openRecord->longitude === null) {
            $updatePayload['longitude'] = $longitude;
        }

        $mergedMetadata = is_array($openRecord->metadata) ? $openRecord->metadata : [];
        if ($metadata !== null && $metadata !== []) {
            $mergedMetadata['clock_out'] = $metadata;
        }
        if ($latitude !== null && $longitude !== null) {
            $mergedMetadata['clock_out_coordinates'] = ['latitude' => $latitude, 'longitude' => $longitude];
        }

        if ($idempotencyKey !== null) {
            if ($openRecord->idempotency_key === null) {
                $updatePayload['idempotency_key'] = $idempotencyKey;
            } else {
                $mergedMetadata['clock_out_idempotency_key'] = $idempotencyKey;
            }
        }

        if ($mergedMetadata !== []) {
            $updatePayload['metadata'] = json_encode($mergedMetadata, JSON_THROW_ON_ERROR);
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

    private function findOpenRecord(string $peopleNo, Carbon $referenceTime): ?Attendance
    {
        $overnightWindowStart = $referenceTime->copy()->subHours(24)->toDateTimeString();

        return Attendance::query()
            ->with('shift')
            ->where('people_no', $peopleNo)
            ->whereNull('clock_out')
            ->where('clock_in', '>=', $overnightWindowStart)
            ->where('clock_in', '<=', $referenceTime->toDateTimeString())
            ->orderByDesc('clock_in')
            ->first();
    }

    private function findIdempotentAttendance(string $idempotencyKey): ?Attendance
    {
        return Attendance::query()
            ->where('idempotency_key', $idempotencyKey)
            ->orWhere('metadata->clock_out_idempotency_key', $idempotencyKey)
            ->first();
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

    private function dispatchLateArrivalNotification(People $person, Attendance $attendance): void
    {
        try {
            $recipient = $person->supervisor?->accountUser ?? $person->user;
            if ($recipient !== null) {
                $recipient->notify(new LateArrivalAlertNotification($person, $attendance));
            }
        } catch (\Throwable $e) {
            Log::warning('Failed to dispatch late arrival notification.', [
                'people_id' => $person->id,
                'attendance_id' => $attendance->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
