<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Device;
use App\Models\LeaveType;
use App\Models\People;
use App\Services\AttendanceClockService;
use App\Services\GeofenceService;
use App\Services\LeaveService;
use App\Services\RegularizationService;
use App\Services\ShiftResolverService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MobileApiController extends Controller
{
    public function __construct(
        private readonly AttendanceClockService $attendanceClockService,
        private readonly GeofenceService $geofenceService,
        private readonly ShiftResolverService $shiftResolver,
        private readonly RegularizationService $regularizationService,
        private readonly LeaveService $leaveService,
    ) {}

    public function clock(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'action' => ['nullable', 'string', Rule::in(['in', 'out', 'auto'])],
            'people_no' => ['nullable', 'string', 'max:50'],
            'device_uid' => ['nullable', 'string', 'max:100'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
            'metadata' => ['nullable', 'array'],
        ]);

        $person = $this->resolvePersonForUser($request, $validated['people_no'] ?? null);
        if ($person === null) {
            return response()->json([
                'status' => 'error',
                'message' => 'Staff profile not found for authenticated user.',
            ], 404);
        }

        $deviceUid = isset($validated['device_uid']) && trim((string) $validated['device_uid']) !== ''
            ? Str::upper(trim((string) $validated['device_uid']))
            : null;
        if ($deviceUid !== null) {
            $device = Device::query()
                ->where('device_uid', $deviceUid)
                ->where('is_active', true)
                ->first();

            if ($device === null) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Target device not found or inactive.',
                ], 404);
            }

            if ($device->hasGeofence()) {
                if (! isset($validated['latitude']) || ! isset($validated['longitude'])) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'GPS coordinates are required for geofenced clock-in/out.',
                    ], 422);
                }

                $lat = (float) $validated['latitude'];
                $lng = (float) $validated['longitude'];
                $distance = $this->geofenceService->distanceMeters(
                    $lat,
                    $lng,
                    (float) $device->latitude,
                    (float) $device->longitude,
                );

                if (! $this->geofenceService->isWithinRadius(
                    $lat,
                    $lng,
                    (float) $device->latitude,
                    (float) $device->longitude,
                    (int) $device->geofence_radius_meters,
                )) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Outside allowed geofence radius.',
                        'distance_meters' => round($distance, 2),
                        'allowed_radius_meters' => $device->geofence_radius_meters,
                    ], 403);
                }
            }
        }

        $result = $this->attendanceClockService->punchFromMobile(
            peopleNo: $person->people_no,
            action: (string) ($validated['action'] ?? 'auto'),
            deviceId: $deviceUid ?: 'mobile-app',
            idempotencyKey: isset($validated['idempotency_key']) ? (string) $validated['idempotency_key'] : null,
            latitude: isset($validated['latitude']) ? (float) $validated['latitude'] : null,
            longitude: isset($validated['longitude']) ? (float) $validated['longitude'] : null,
            metadata: isset($validated['metadata']) && is_array($validated['metadata']) ? $validated['metadata'] : null,
        );

        return response()->json([
            'status' => $result['status'],
            'message' => $result['message'],
            'idempotent' => $result['idempotent'],
            'action' => $result['action'] ?? null,
            'attendance' => isset($result['attendance']) ? $result['attendance']->toArray() : null,
        ], $result['status'] === 'error' ? 422 : 200);
    }

    public function attendance(Request $request): JsonResponse
    {
        $person = $this->resolvePersonForUser($request, $request->query('people_no'));
        if ($person === null) {
            return response()->json([
                'status' => 'error',
                'message' => 'Staff profile not found for authenticated user.',
            ], 404);
        }

        $perPage = max(1, min(100, (int) $request->query('per_page', 15)));
        $records = Attendance::query()
            ->with('shift')
            ->where('people_no', $person->people_no)
            ->orderByDesc('clock_in')
            ->orderByDesc('id')
            ->paginate($perPage);

        $currentShift = $this->shiftResolver->resolveForPerson($person, Carbon::now());

        return response()->json([
            'person' => [
                'id' => $person->id,
                'people_no' => $person->people_no,
                'fullname' => $person->fullname,
            ],
            'current_shift' => $currentShift?->only([
                'id',
                'name',
                'code',
                'start_time',
                'end_time',
                'is_overnight',
                'grace_minutes',
                'early_leave_grace_minutes',
            ]),
            'attendances' => $records,
        ]);
    }

    public function storeRegularization(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'people_no' => ['nullable', 'string', 'max:50'],
            'attendance_id' => ['nullable', 'integer', 'exists:module_attendances,id'],
            'target_date' => ['required', 'date'],
            'requested_clock_in' => ['nullable', 'date'],
            'requested_clock_out' => ['nullable', 'date'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $person = $this->resolvePersonForUser($request, $validated['people_no'] ?? null);
        if ($person === null) {
            return response()->json([
                'status' => 'error',
                'message' => 'Staff profile not found for authenticated user.',
            ], 404);
        }

        $attendance = null;
        if (isset($validated['attendance_id'])) {
            $attendance = Attendance::query()
                ->where('id', (int) $validated['attendance_id'])
                ->where('people_no', $person->people_no)
                ->first();

            if ($attendance === null) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Attendance record not found for this staff member.',
                ], 404);
            }
        }

        try {
            $regularization = $this->regularizationService->submit(
                person: $person,
                targetDate: Carbon::parse((string) $validated['target_date']),
                requestedClockIn: isset($validated['requested_clock_in']) ? Carbon::parse((string) $validated['requested_clock_in']) : null,
                requestedClockOut: isset($validated['requested_clock_out']) ? Carbon::parse((string) $validated['requested_clock_out']) : null,
                reason: (string) $validated['reason'],
                attendance: $attendance,
                userId: (int) $request->user()->id,
            );
        } catch (DomainException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Regularization request submitted.',
            'regularization' => $regularization,
        ], 201);
    }

    public function storeLeave(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'people_no' => ['nullable', 'string', 'max:50'],
            'leave_type_id' => ['required', 'integer', 'exists:leave_types,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'half_day' => ['nullable', 'string', Rule::in(['none', 'am', 'pm'])],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $person = $this->resolvePersonForUser($request, $validated['people_no'] ?? null);
        if ($person === null) {
            return response()->json([
                'status' => 'error',
                'message' => 'Staff profile not found for authenticated user.',
            ], 404);
        }

        $leaveType = LeaveType::query()
            ->where('id', (int) $validated['leave_type_id'])
            ->where('is_active', true)
            ->first();

        if ($leaveType === null) {
            return response()->json([
                'status' => 'error',
                'message' => 'Leave type not found or inactive.',
            ], 422);
        }

        try {
            $leaveRequest = $this->leaveService->submit(
                person: $person,
                leaveType: $leaveType,
                startDate: Carbon::parse((string) $validated['start_date']),
                endDate: Carbon::parse((string) $validated['end_date']),
                halfDay: (string) ($validated['half_day'] ?? 'none'),
                reason: (string) $validated['reason'],
                userId: (int) $request->user()->id,
            );
        } catch (DomainException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Leave request submitted.',
            'leave_request' => $leaveRequest,
        ], 201);
    }

    private function resolvePersonForUser(Request $request, ?string $peopleNo = null): ?People
    {
        $userId = $request->user()?->id;
        if ($userId === null) {
            return null;
        }

        $accountQuery = People::query()->where('account_user_id', $userId);
        if (is_string($peopleNo) && trim($peopleNo) !== '') {
            $accountQuery->where('people_no', Str::upper(trim($peopleNo)));
        }

        $accountPerson = $accountQuery->first();
        if ($accountPerson !== null) {
            return $accountPerson;
        }

        $fallbackQuery = People::query()->where('user_id', $userId);
        if (is_string($peopleNo) && trim($peopleNo) !== '') {
            $fallbackQuery->where('people_no', Str::upper(trim($peopleNo)));
        }

        return $fallbackQuery->first();
    }
}
