<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\PeopleCredential;
use App\Services\AttendanceClockService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DeviceApiController extends Controller
{
    public function __construct(
        private readonly AttendanceClockService $attendanceClockService,
    ) {}

    public function heartbeat(Request $request): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');
        $device->forceFill(['last_heartbeat_at' => now()])->save();

        return response()->json([
            'status' => 'ok',
            'server_time_utc' => now('UTC')->toIso8601String(),
            'device' => [
                'device_uid' => $device->device_uid,
                'type' => $device->type,
                'allowed_methods' => $device->allowed_methods ?? [],
                'is_active' => $device->is_active,
            ],
        ]);
    }

    public function clock(Request $request): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');

        $validated = $request->validate([
            'credential_type' => ['nullable', 'string', Rule::in(PeopleCredential::TYPES)],
            'credential_uid' => ['nullable', 'string', 'max:191', 'required_with:credential_type'],
            'people_no' => ['nullable', 'string', 'max:50'],
            'action' => ['nullable', 'string', Rule::in(['in', 'out', 'auto'])],
            'punched_at' => ['nullable', 'date'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'metadata' => ['nullable', 'array'],
        ]);

        if (empty($validated['credential_type']) && empty($validated['people_no'])) {
            return response()->json([
                'status' => 'error',
                'message' => 'Either credential_type + credential_uid or people_no is required.',
            ], 422);
        }

        $result = $this->processDevicePunch($device, $validated);

        return response()->json($result['payload'], $result['http_status']);
    }

    public function sync(Request $request): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');

        $validated = $request->validate([
            'punches' => ['required', 'array', 'min:1', 'max:100'],
            'punches.*.credential_type' => ['nullable', 'string', Rule::in(PeopleCredential::TYPES)],
            'punches.*.credential_uid' => ['nullable', 'string', 'max:191'],
            'punches.*.people_no' => ['nullable', 'string', 'max:50'],
            'punches.*.action' => ['nullable', 'string', Rule::in(['in', 'out', 'auto'])],
            'punches.*.punched_at' => ['required', 'date'],
            'punches.*.idempotency_key' => ['required', 'string', 'max:64'],
            'punches.*.latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'punches.*.longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'punches.*.metadata' => ['nullable', 'array'],
        ]);

        $results = [];

        foreach ($validated['punches'] as $index => $punch) {
            try {
                $processed = DB::transaction(fn (): array => $this->processDevicePunch($device, $punch));
                $results[] = [
                    'index' => $index,
                    'idempotency_key' => $punch['idempotency_key'],
                    'status' => $processed['payload']['status'],
                    'message' => $processed['payload']['message'],
                    'idempotent' => $processed['payload']['idempotent'] ?? false,
                    'attendance_id' => $processed['payload']['attendance']['id'] ?? null,
                ];
            } catch (\Throwable $e) {
                $results[] = [
                    'index' => $index,
                    'idempotency_key' => $punch['idempotency_key'],
                    'status' => 'error',
                    'message' => 'Failed to process punch.',
                    'idempotent' => false,
                    'attendance_id' => null,
                ];
            }
        }

        $device->forceFill(['last_heartbeat_at' => now()])->save();

        return response()->json([
            'status' => 'ok',
            'processed' => count($results),
            'results' => $results,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{http_status: int, payload: array<string, mixed>}
     */
    private function processDevicePunch(Device $device, array $data): array
    {
        $credentialType = isset($data['credential_type']) ? trim((string) $data['credential_type']) : null;
        $credentialUid = isset($data['credential_uid']) ? trim((string) $data['credential_uid']) : null;
        $peopleNo = isset($data['people_no']) ? Str::upper(trim((string) $data['people_no'])) : null;

        $clockMethod = $credentialType ?: $device->type;
        $allowedMethods = is_array($device->allowed_methods) ? $device->allowed_methods : [];

        if ($allowedMethods !== []) {
            if ($credentialType !== null && ! in_array($credentialType, $allowedMethods, true)) {
                return [
                    'http_status' => 403,
                    'payload' => [
                        'status' => 'error',
                        'message' => 'Credential method is not allowed on this device.',
                        'idempotent' => false,
                    ],
                ];
            }

            if ($credentialType === null && ! in_array('kiosk', $allowedMethods, true) && ! in_array('people_no', $allowedMethods, true)) {
                return [
                    'http_status' => 403,
                    'payload' => [
                        'status' => 'error',
                        'message' => 'Manual staff number entry is not allowed on this device.',
                        'idempotent' => false,
                    ],
                ];
            }
        }

        if ($credentialType !== null && $credentialUid !== null) {
            $credential = PeopleCredential::query()
                ->active()
                ->with('person')
                ->where('credential_type', $credentialType)
                ->where('credential_uid', $credentialUid)
                ->first();

            if ($credential === null || $credential->person === null) {
                return [
                    'http_status' => 404,
                    'payload' => [
                        'status' => 'error',
                        'message' => 'Active credential not found.',
                        'idempotent' => false,
                    ],
                ];
            }

            $peopleNo = $credential->person->people_no;
        }

        if ($peopleNo === null || $peopleNo === '') {
            return [
                'http_status' => 422,
                'payload' => [
                    'status' => 'error',
                    'message' => 'Unable to resolve staff member.',
                    'idempotent' => false,
                ],
            ];
        }

        $punchedAt = isset($data['punched_at']) ? Carbon::parse((string) $data['punched_at']) : null;

        $result = $this->attendanceClockService->punchFromDevice(
            peopleNo: $peopleNo,
            action: (string) ($data['action'] ?? 'auto'),
            clockMethod: $clockMethod,
            deviceId: $device->device_uid,
            punchedAt: $punchedAt,
            idempotencyKey: isset($data['idempotency_key']) ? (string) $data['idempotency_key'] : null,
            latitude: isset($data['latitude']) ? (float) $data['latitude'] : null,
            longitude: isset($data['longitude']) ? (float) $data['longitude'] : null,
            metadata: isset($data['metadata']) && is_array($data['metadata']) ? $data['metadata'] : null,
        );

        $httpStatus = $result['status'] === 'error' ? 422 : 200;

        return [
            'http_status' => $httpStatus,
            'payload' => [
                'status' => $result['status'],
                'message' => $result['message'],
                'idempotent' => $result['idempotent'],
                'action' => $result['action'] ?? null,
                'attendance' => isset($result['attendance']) ? $result['attendance']->toArray() : null,
            ],
        ];
    }
}
