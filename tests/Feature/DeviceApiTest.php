<?php

declare(strict_types=1);

use App\Models\Attendance;
use App\Models\Departments;
use App\Models\Device;
use App\Models\Levels;
use App\Models\People;
use App\Models\PeopleCredential;
use App\Models\Shift;
use App\Models\ShiftAssignment;
use App\Models\Units;
use App\Models\User;
use Carbon\Carbon;

function createDeviceFixture(array $overrides = []): array
{
    $user = User::create([
        'name' => 'Device Admin',
        'email' => 'device-admin-'.uniqid().'@example.com',
        'password' => bcrypt('StrongP@ssw0rd123!'),
    ]);

    $dept = Departments::create(['name' => 'Eng', 'tag' => 'ENG', 'user_id' => $user->id]);
    $unit = Units::create(['name' => 'Core', 'tag' => 'COR', 'user_id' => $user->id]);
    $level = Levels::create(['name' => 'Staff', 'tag' => 'STF', 'user_id' => $user->id]);

    $person = People::create([
        'fullname' => 'Jane Doe',
        'level_id' => $level->id,
        'department_id' => $dept->id,
        'unit_id' => $unit->id,
        'user_id' => $user->id,
        'people_no' => 'MY2026ENG'.random_int(1000, 9999),
    ]);

    $plainToken = 'test-device-token-'.uniqid();
    $device = Device::create(array_merge([
        'name' => 'Lobby NFC Terminal',
        'device_uid' => 'DEV-'.strtoupper(uniqid()),
        'type' => Device::TYPE_NFC_READER,
        'location' => 'Main Lobby',
        'allowed_methods' => ['nfc_card', 'apple_nfc'],
        'api_token_hash' => hash('sha256', $plainToken),
        'hmac_secret' => null,
        'is_active' => true,
        'ip_whitelist' => null,
        'user_id' => $user->id,
    ], $overrides));

    return [$user, $person, $device, $plainToken];
}

test('device heartbeat authenticates via bearer token and updates last_heartbeat_at', function () {
    [, , $device, $plainToken] = createDeviceFixture();

    $this->postJson('/api/v1/devices/heartbeat', [], [
        'Authorization' => 'Bearer '.$plainToken,
        'X-Device-Uid' => $device->device_uid,
    ])->assertOk()
        ->assertJsonPath('status', 'ok')
        ->assertJsonPath('device.device_uid', $device->device_uid);

    expect($device->fresh()->last_heartbeat_at)->not->toBeNull();

    // Invalid token rejected
    $this->postJson('/api/v1/devices/heartbeat', [], [
        'Authorization' => 'Bearer wrong-token',
        'X-Device-Uid' => $device->device_uid,
    ])->assertUnauthorized();

    // Inactive device rejected
    $device->update(['is_active' => false]);
    $this->postJson('/api/v1/devices/heartbeat', [], [
        'Authorization' => 'Bearer '.$plainToken,
        'X-Device-Uid' => $device->device_uid,
    ])->assertForbidden();
});

test('device middleware enforces IP whitelist and HMAC signature replay window', function () {
    $hmacSecret = 'super-secret-hmac-key-32-bytes-long';
    [, , $device, $plainToken] = createDeviceFixture([
        'hmac_secret' => $hmacSecret,
        'ip_whitelist' => ['127.0.0.1'],
    ]);

    $body = json_encode(['ping' => true], JSON_THROW_ON_ERROR);
    $timestamp = (string) time();
    $validSig = hash_hmac('sha256', $timestamp.'.'.$body, $hmacSecret);

    // Valid HMAC & whitelisted IP
    $this->call(
        'POST',
        '/api/v1/devices/heartbeat',
        [],
        [],
        [],
        [
            'HTTP_AUTHORIZATION' => 'Bearer '.$plainToken,
            'HTTP_X_DEVICE_UID' => $device->device_uid,
            'HTTP_X_DEVICE_TIMESTAMP' => $timestamp,
            'HTTP_X_DEVICE_SIGNATURE' => $validSig,
            'CONTENT_TYPE' => 'application/json',
            'REMOTE_ADDR' => '127.0.0.1',
        ],
        $body
    )->assertOk();

    // Expired timestamp (> 300s)
    $oldTs = (string) (time() - 350);
    $oldSig = hash_hmac('sha256', $oldTs.'.'.$body, $hmacSecret);
    $this->call(
        'POST',
        '/api/v1/devices/heartbeat',
        [],
        [],
        [],
        [
            'HTTP_AUTHORIZATION' => 'Bearer '.$plainToken,
            'HTTP_X_DEVICE_UID' => $device->device_uid,
            'HTTP_X_DEVICE_TIMESTAMP' => $oldTs,
            'HTTP_X_DEVICE_SIGNATURE' => $oldSig,
            'CONTENT_TYPE' => 'application/json',
            'REMOTE_ADDR' => '127.0.0.1',
        ],
        $body
    )->assertUnauthorized();

    // Non-whitelisted IP
    $this->call(
        'POST',
        '/api/v1/devices/heartbeat',
        [],
        [],
        [],
        [
            'HTTP_AUTHORIZATION' => 'Bearer '.$plainToken,
            'HTTP_X_DEVICE_UID' => $device->device_uid,
            'HTTP_X_DEVICE_TIMESTAMP' => $timestamp,
            'HTTP_X_DEVICE_SIGNATURE' => $validSig,
            'CONTENT_TYPE' => 'application/json',
            'REMOTE_ADDR' => '10.99.99.99',
        ],
        $body
    )->assertForbidden();
});

test('device clock resolves active credential, checks allowed methods, and handles idempotency', function () {
    [$user, $person, $device, $plainToken] = createDeviceFixture();

    $activeCred = PeopleCredential::create([
        'people_id' => $person->id,
        'credential_type' => PeopleCredential::TYPE_NFC_CARD,
        'credential_uid' => 'NFC-001122',
        'label' => 'Staff Badge',
        'is_active' => true,
        'user_id' => $user->id,
    ]);

    PeopleCredential::create([
        'people_id' => $person->id,
        'credential_type' => PeopleCredential::TYPE_APPLE_NFC,
        'credential_uid' => 'APPLE-REVOKED',
        'is_active' => false,
        'revoked_at' => now(),
        'user_id' => $user->id,
    ]);

    PeopleCredential::create([
        'people_id' => $person->id,
        'credential_type' => PeopleCredential::TYPE_THUMBPRINT,
        'credential_uid' => 'FP-999',
        'is_active' => true,
        'user_id' => $user->id,
    ]);

    $headers = [
        'Authorization' => 'Bearer '.$plainToken,
        'X-Device-Uid' => $device->device_uid,
    ];

    // Disallowed method on device
    $this->postJson('/api/v1/devices/clock', [
        'credential_type' => PeopleCredential::TYPE_THUMBPRINT,
        'credential_uid' => 'FP-999',
    ], $headers)->assertForbidden();

    // Revoked credential rejected
    $this->postJson('/api/v1/devices/clock', [
        'credential_type' => PeopleCredential::TYPE_APPLE_NFC,
        'credential_uid' => 'APPLE-REVOKED',
    ], $headers)->assertNotFound();

    // Valid clock-in with idempotency_key
    $first = $this->postJson('/api/v1/devices/clock', [
        'credential_type' => PeopleCredential::TYPE_NFC_CARD,
        'credential_uid' => $activeCred->credential_uid,
        'action' => 'in',
        'idempotency_key' => 'idem-in-001',
        'metadata' => ['signal' => -45],
    ], $headers)->assertOk()
        ->assertJsonPath('status', 'success')
        ->assertJsonPath('idempotent', false)
        ->assertJsonPath('attendance.clock_method', 'nfc_card')
        ->assertJsonPath('attendance.device_id', $device->device_uid);

    // Replay same idempotency_key returns existing record without duplicating
    $this->postJson('/api/v1/devices/clock', [
        'credential_type' => PeopleCredential::TYPE_NFC_CARD,
        'credential_uid' => $activeCred->credential_uid,
        'action' => 'in',
        'idempotency_key' => 'idem-in-001',
    ], $headers)->assertOk()
        ->assertJsonPath('idempotent', true)
        ->assertJsonPath('attendance.id', $first->json('attendance.id'));

    expect(Attendance::where('people_no', $person->people_no)->count())->toBe(1);
});

test('device batch sync processes offline buffered punches idempotently with shift calculation', function () {
    [$user, $person, $device, $plainToken] = createDeviceFixture();

    $shift = Shift::create([
        'name' => 'Day Shift',
        'code' => 'DAY-SYNC',
        'start_time' => '09:00:00',
        'end_time' => '18:00:00',
        'grace_minutes' => 10,
        'early_leave_grace_minutes' => 0,
        'break_minutes' => 60,
        'overtime_threshold_minutes' => 480,
        'work_days' => [1, 2, 3, 4, 5],
        'is_active' => true,
        'user_id' => $user->id,
    ]);

    ShiftAssignment::create([
        'shift_id' => $shift->id,
        'assignable_type' => People::class,
        'assignable_id' => $person->id,
        'effective_from' => '2026-01-01',
        'user_id' => $user->id,
    ]);

    PeopleCredential::create([
        'people_id' => $person->id,
        'credential_type' => PeopleCredential::TYPE_NFC_CARD,
        'credential_uid' => 'NFC-BATCH-1',
        'is_active' => true,
        'user_id' => $user->id,
    ]);

    $punchInAt = Carbon::parse('2026-12-03 09:20:00', config('app.timezone'))->toIso8601String();
    $punchOutAt = Carbon::parse('2026-12-03 18:20:00', config('app.timezone'))->toIso8601String();

    $response = $this->postJson('/api/v1/devices/sync', [
        'punches' => [
            [
                'credential_type' => 'nfc_card',
                'credential_uid' => 'NFC-BATCH-1',
                'action' => 'in',
                'punched_at' => $punchInAt,
                'idempotency_key' => 'batch-in-1',
            ],
            [
                'credential_type' => 'nfc_card',
                'credential_uid' => 'NFC-BATCH-1',
                'action' => 'out',
                'punched_at' => $punchOutAt,
                'idempotency_key' => 'batch-out-1',
            ],
            [
                'credential_type' => 'nfc_card',
                'credential_uid' => 'NFC-BATCH-1',
                'action' => 'in',
                'punched_at' => $punchInAt,
                'idempotency_key' => 'batch-in-1',
            ],
        ],
    ], [
        'Authorization' => 'Bearer '.$plainToken,
        'X-Device-Uid' => $device->device_uid,
    ])->assertOk()
        ->assertJsonPath('status', 'ok')
        ->assertJsonPath('processed', 3)
        ->assertJsonPath('results.0.idempotent', false)
        ->assertJsonPath('results.1.idempotent', false)
        ->assertJsonPath('results.2.idempotent', true);

    $attendance = Attendance::find($response->json('results.0.attendance_id'));
    expect($attendance)->not->toBeNull()
        ->and($attendance->late_minutes)->toBe(20)
        ->and($attendance->worked_minutes)->toBe(480)
        ->and($attendance->status)->toBe('Late');
});

test('device heartbeat authenticates lowercase X-Device-Uid against uppercase stored device_uid', function () {
    [, , $device, $plainToken] = createDeviceFixture([
        'device_uid' => 'DEV-UPPER-01',
    ]);

    $this->postJson('/api/v1/devices/heartbeat', [], [
        'Authorization' => 'Bearer '.$plainToken,
        'X-Device-Uid' => 'dev-upper-01',
    ])->assertOk()
        ->assertJsonPath('status', 'ok')
        ->assertJsonPath('device.device_uid', 'DEV-UPPER-01');
});
