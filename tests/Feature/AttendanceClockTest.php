<?php

declare(strict_types=1);

use App\Models\AppSetting;
use App\Models\Attendance;
use App\Models\Levels;
use App\Models\People;
use App\Models\User;
use App\Services\AttendanceClockService;
use Carbon\Carbon;

beforeEach(function () {
    $this->user = User::create([
        'name' => 'Admin',
        'email' => 'admin@example.com',
        'password' => bcrypt('StrongP@ssw0rd123!'),
    ]);

    $this->level = Levels::create([
        'name' => 'Staff',
        'tag' => 'STF',
        'user_id' => $this->user->id,
    ]);

    $this->person = People::create([
        'fullname' => 'Jane Doe',
        'level_id' => $this->level->id,
        'user_id' => $this->user->id,
        'people_no' => 'MY2026STF0001',
    ]);
});

test('clock in marks Normal before 24h limit and Late after 24h limit', function () {
    AppSetting::create([
        'parameter' => 'clock_in_time_limit',
        'value' => '10:00:00',
        'user_id' => $this->user->id,
    ]);

    $service = app(AttendanceClockService::class);

    // 09:30 AM -> Normal
    Carbon::setTestNow(Carbon::create(2026, 6, 15, 9, 30, 0, config('app.timezone')));
    $res1 = $service->clockIn('MY2026STF0001');
    expect($res1['status'])->toBe('success');
    expect($res1['attendance']->status)->toBe('Normal');

    // Next day 13:30 (1:30 PM) -> Late (verifies 24h comparison, not 12h 01:30 < 10:00 bug!)
    Carbon::setTestNow(Carbon::create(2026, 6, 16, 13, 30, 0, config('app.timezone')));
    $res2 = $service->clockIn('MY2026STF0001', 'nfc_card', 'TERM-01');
    expect($res2['status'])->toBe('success');
    expect($res2['attendance']->status)->toBe('Late');
    expect($res2['attendance']->clock_method)->toBe('nfc_card');
    expect($res2['attendance']->device_id)->toBe('TERM-01');

    Carbon::setTestNow();
});

test('clock in falls back to config when clock_in_time_limit setting is missing', function () {
    Carbon::setTestNow(Carbon::create(2026, 6, 15, 8, 0, 0, config('app.timezone')));

    $res = app(AttendanceClockService::class)->clockIn('MY2026STF0001');
    expect($res['status'])->toBe('success');
    expect($res['attendance']->status)->toBe('Normal');

    Carbon::setTestNow();
});

test('clock out only updates today open record and preserves historical clock_out', function () {
    $yesterdayIn = Carbon::create(2026, 6, 14, 8, 30, 0, config('app.timezone'));
    $yesterdayOut = Carbon::create(2026, 6, 14, 17, 30, 0, config('app.timezone'));

    $historical = Attendance::create([
        'people_no' => 'MY2026STF0001',
        'clock_in' => $yesterdayIn->toDateTimeString(),
        'clock_out' => $yesterdayOut->toDateTimeString(),
        'status' => 'Normal',
    ]);

    Carbon::setTestNow(Carbon::create(2026, 6, 15, 8, 45, 0, config('app.timezone')));
    $service = app(AttendanceClockService::class);
    $service->clockIn('MY2026STF0001');

    Carbon::setTestNow(Carbon::create(2026, 6, 15, 18, 0, 0, config('app.timezone')));
    $outRes = $service->clockOut('MY2026STF0001');
    expect($outRes['status'])->toBe('success');

    // Historical record must remain untouched!
    expect($historical->fresh()->clock_out->format('Y-m-d H:i:s'))->toBe($yesterdayOut->format('Y-m-d H:i:s'));

    // Duplicate clock out returns warning
    expect($service->clockOut('MY2026STF0001')['status'])->toBe('warning');

    Carbon::setTestNow();
});

test('kiosk POST endpoint is rate limited', function () {
    for ($i = 0; $i < 10; $i++) {
        $this->post('/', ['people_no' => 'UNKNOWN', 'clock_in' => 'in'])->assertRedirect();
    }

    $this->post('/', ['people_no' => 'UNKNOWN', 'clock_in' => 'in'])->assertStatus(429);
});
