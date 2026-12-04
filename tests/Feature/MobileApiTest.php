<?php

declare(strict_types=1);

use App\Models\Attendance;
use App\Models\Departments;
use App\Models\Device;
use App\Models\LeaveType;
use App\Models\Levels;
use App\Models\People;
use App\Models\Units;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use Spatie\Activitylog\Models\Activity;

function createMobileFixture(): array
{
    $user = User::create([
        'name' => 'Mobile Staff',
        'email' => 'mobile-'.uniqid().'@example.com',
        'password' => bcrypt('StrongP@ssw0rd123!'),
    ]);

    $dept = Departments::create(['name' => 'Sales', 'tag' => 'SLS', 'user_id' => $user->id]);
    $unit = Units::create(['name' => 'Field', 'tag' => 'FLD', 'user_id' => $user->id]);
    $level = Levels::create(['name' => 'Executive', 'tag' => 'EXE', 'user_id' => $user->id]);

    $person = People::create([
        'fullname' => 'Mobile User',
        'level_id' => $level->id,
        'department_id' => $dept->id,
        'unit_id' => $unit->id,
        'user_id' => $user->id,
        'people_no' => 'MY2026SLS'.random_int(1000, 9999),
    ]);

    return [$user, $person];
}

test('mobile auth token endpoint issues sanctum token and never logs password', function () {
    [$user] = createMobileFixture();

    $this->postJson('/api/v1/auth/token', [
        'email' => $user->email,
        'password' => 'WrongPassword!',
        'device_name' => 'iPhone 16',
    ])->assertUnauthorized();

    $res = $this->postJson('/api/v1/auth/token', [
        'email' => $user->email,
        'password' => 'StrongP@ssw0rd123!',
        'device_name' => 'iPhone 16',
    ])->assertOk()
        ->assertJsonStructure(['token', 'token_type', 'user' => ['id', 'name', 'email']]);

    expect($res->json('token'))->toBeString()->not->toBeEmpty();

    $logs = Activity::all()->toJson();
    expect($logs)->not->toContain('StrongP@ssw0rd123!');
});

test('mobile clock enforces geofence radius when device_uid has coordinates', function () {
    [$user, $person] = createMobileFixture();

    $branchDevice = Device::create([
        'name' => 'HQ Geofence',
        'device_uid' => 'HQ-GEO-01',
        'type' => Device::TYPE_KIOSK,
        'allowed_methods' => ['mobile'],
        'api_token_hash' => hash('sha256', 'unused'),
        'is_active' => true,
        'latitude' => 3.1390030,
        'longitude' => 101.6868550,
        'geofence_radius_meters' => 150,
        'user_id' => $user->id,
    ]);

    Sanctum::actingAs($user);

    // Missing coordinates rejected
    $this->postJson('/api/v1/mobile/clock', [
        'action' => 'in',
        'device_uid' => $branchDevice->device_uid,
    ])->assertUnprocessable();

    // Outside geofence (~10km away) rejected
    $this->postJson('/api/v1/mobile/clock', [
        'action' => 'in',
        'device_uid' => $branchDevice->device_uid,
        'latitude' => 3.2390030,
        'longitude' => 101.6868550,
    ])->assertForbidden()
        ->assertJsonPath('allowed_radius_meters', 150);

    // Inside geofence (~15m away) succeeds
    $this->postJson('/api/v1/mobile/clock', [
        'action' => 'in',
        'device_uid' => $branchDevice->device_uid,
        'latitude' => 3.1391000,
        'longitude' => 101.6869000,
        'idempotency_key' => 'mob-in-1',
    ])->assertOk()
        ->assertJsonPath('status', 'success')
        ->assertJsonPath('attendance.clock_method', 'mobile');

    expect(Attendance::where('people_no', $person->people_no)->count())->toBe(1);
});

test('mobile attendance history, regularization, and leave endpoints work', function () {
    [$user, $person] = createMobileFixture();
    Sanctum::actingAs($user);

    $this->postJson('/api/v1/mobile/clock', [
        'action' => 'in',
        'idempotency_key' => 'mob-hist-1',
    ])->assertOk();

    $this->getJson('/api/v1/mobile/attendance')
        ->assertOk()
        ->assertJsonPath('person.people_no', $person->people_no)
        ->assertJsonCount(1, 'attendances.data');

    $this->postJson('/api/v1/mobile/regularizations', [
        'target_date' => '2026-12-02',
        'requested_clock_in' => '2026-12-02 09:00:00',
        'requested_clock_out' => '2026-12-02 18:00:00',
        'reason' => 'Forgot to tap NFC card',
    ])->assertCreated()
        ->assertJsonPath('status', 'success');

    $leaveType = LeaveType::create([
        'name' => 'Annual Leave',
        'code' => 'AL-MOB',
        'default_days_per_year' => 14,
        'is_paid' => true,
        'requires_attachment' => false,
        'is_active' => true,
        'user_id' => $user->id,
    ]);

    $this->postJson('/api/v1/mobile/leaves', [
        'leave_type_id' => $leaveType->id,
        'start_date' => '2026-12-15',
        'end_date' => '2026-12-16',
        'half_day' => 'none',
        'reason' => 'Family trip',
    ])->assertCreated()
        ->assertJsonPath('status', 'success');
});

test('mobile clock rejects cross-user idempotency_key reuse with 422', function () {
    [$userA, $personA] = createMobileFixture();
    [$userB, $personB] = createMobileFixture();

    Sanctum::actingAs($userA);
    $first = $this->postJson('/api/v1/mobile/clock', [
        'action' => 'in',
        'idempotency_key' => 'shared-key-1',
    ])->assertOk()
        ->assertJsonPath('status', 'success');

    $attendanceIdA = $first->json('attendance.id');
    expect($attendanceIdA)->not->toBeNull();

    Sanctum::actingAs($userB);
    $second = $this->postJson('/api/v1/mobile/clock', [
        'action' => 'in',
        'idempotency_key' => 'shared-key-1',
    ])->assertUnprocessable()
        ->assertJsonPath('status', 'error');

    expect($second->json('attendance'))->toBeNull()
        ->and(Attendance::where('people_no', $personB->people_no)->count())->toBe(0)
        ->and(Attendance::where('people_no', $personA->people_no)->count())->toBe(1);
});
