<?php

declare(strict_types=1);

use App\Models\Holiday;
use App\Models\Levels;
use App\Models\People;
use App\Models\Shift;
use App\Models\ShiftAssignment;
use App\Models\User;
use App\Services\AttendanceClockService;
use Carbon\Carbon;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->user = User::create([
        'name' => 'Admin',
        'email' => 'shiftclock@example.com',
        'password' => bcrypt('StrongP@ssw0rd123!'),
    ]);

    $this->level = Levels::create([
        'name' => 'Staff',
        'tag' => 'STF',
        'user_id' => $this->user->id,
    ]);

    $this->person = People::create([
        'fullname' => 'John Shift',
        'level_id' => $this->level->id,
        'user_id' => $this->user->id,
        'people_no' => 'MY2026STF0099',
    ]);
});

test('clock in and clock out with assigned day shift records all time engine metrics', function () {
    $shift = Shift::create([
        'name' => 'Day Shift',
        'code' => 'DAY1',
        'start_time' => '09:00:00',
        'end_time' => '18:00:00',
        'is_overnight' => false,
        'grace_minutes' => 10,
        'early_leave_grace_minutes' => 5,
        'break_minutes' => 60,
        'overtime_threshold_minutes' => 480,
        'work_days' => [1, 2, 3, 4, 5],
        'is_active' => true,
        'user_id' => $this->user->id,
    ]);

    ShiftAssignment::create([
        'shift_id' => $shift->id,
        'assignable_type' => People::class,
        'assignable_id' => $this->person->id,
        'effective_from' => '2026-06-01',
        'user_id' => $this->user->id,
    ]);

    $service = app(AttendanceClockService::class);

    // Clock in 20 minutes late -> Late, late_minutes = 20
    Carbon::setTestNow(Carbon::create(2026, 6, 15, 9, 20, 0, config('app.timezone')));
    $inRes = $service->clockIn('MY2026STF0099');

    expect($inRes['status'])->toBe('success');
    expect($inRes['attendance']->shift_id)->toBe($shift->id);
    expect($inRes['attendance']->status)->toBe('Late');
    expect($inRes['attendance']->late_minutes)->toBe(20);
    expect($inRes['attendance']->is_holiday)->toBeFalse();

    // Clock out at 19:20 -> 10h gross - 1h break = 540m worked, 60m OT, 0 early leave
    Carbon::setTestNow(Carbon::create(2026, 6, 15, 19, 20, 0, config('app.timezone')));
    $outRes = $service->clockOut('MY2026STF0099');

    expect($outRes['status'])->toBe('success');
    expect($outRes['attendance']->early_leave_minutes)->toBe(0);
    expect($outRes['attendance']->worked_minutes)->toBe(540);
    expect($outRes['attendance']->overtime_minutes)->toBe(60);

    Carbon::setTestNow();
});

test('overnight shift clock out closes previous calendar day open punch within 24 hours', function () {
    $nightShift = Shift::create([
        'name' => 'Night Shift',
        'code' => 'NIGHT1',
        'start_time' => '22:00:00',
        'end_time' => '06:00:00',
        'is_overnight' => true,
        'grace_minutes' => 15,
        'early_leave_grace_minutes' => 10,
        'break_minutes' => 30,
        'overtime_threshold_minutes' => 450,
        'work_days' => [1, 2, 3, 4, 5],
        'is_active' => true,
        'user_id' => $this->user->id,
    ]);

    ShiftAssignment::create([
        'shift_id' => $nightShift->id,
        'assignable_type' => People::class,
        'assignable_id' => $this->person->id,
        'effective_from' => '2026-06-01',
        'user_id' => $this->user->id,
    ]);

    $service = app(AttendanceClockService::class);

    Carbon::setTestNow(Carbon::create(2026, 6, 15, 22, 10, 0, config('app.timezone')));
    $inRes = $service->clockIn('MY2026STF0099');
    expect($inRes['attendance']->status)->toBe('Normal');

    // Clock out next morning at 06:40 -> 8h30m gross (510m) - 30m break = 480m worked, 30m OT
    Carbon::setTestNow(Carbon::create(2026, 6, 16, 6, 40, 0, config('app.timezone')));
    $outRes = $service->clockOut('MY2026STF0099');

    expect($outRes['status'])->toBe('success');
    expect($outRes['attendance']->id)->toBe($inRes['attendance']->id);
    expect($outRes['attendance']->worked_minutes)->toBe(480);
    expect($outRes['attendance']->overtime_minutes)->toBe(30);
    expect($outRes['attendance']->early_leave_minutes)->toBe(0);

    Carbon::setTestNow();
});

test('holiday clock in marks attendance as Holiday and attendances index displays shift columns', function () {
    $shift = Shift::create([
        'name' => 'Standard Shift',
        'code' => 'STD1',
        'start_time' => '09:00:00',
        'end_time' => '18:00:00',
        'work_days' => [1, 2, 3, 4, 5],
        'is_active' => true,
        'user_id' => $this->user->id,
    ]);

    Holiday::create([
        'name' => 'Public Holiday',
        'holiday_date' => '2026-06-15',
        'is_recurring' => false,
        'is_paid' => true,
        'user_id' => $this->user->id,
    ]);

    Carbon::setTestNow(Carbon::create(2026, 6, 15, 9, 0, 0, config('app.timezone')));
    $res = app(AttendanceClockService::class)->clockIn('MY2026STF0099');
    expect($res['attendance']->is_holiday)->toBeTrue();
    expect($res['attendance']->status)->toBe('Holiday');
    expect($res['attendance']->shift_id)->toBe($shift->id);

    $role = Role::firstOrCreate(['name' => 'AttendanceViewer', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'attendances', 'guard_name' => 'web']);
    $role->givePermissionTo('attendances');
    $this->user->assignRole($role);

    $this->actingAs($this->user)
        ->get('/attendances')
        ->assertOk()
        ->assertSee('Standard Shift')
        ->assertSee('Holiday');

    Carbon::setTestNow();
});

test('overnight shift post-midnight clock-in anchors to previous day shift start', function () {
    $nightShift = Shift::create([
        'name' => 'Night Shift Anchor',
        'code' => 'NIGHT2',
        'start_time' => '22:00:00',
        'end_time' => '06:00:00',
        'is_overnight' => true,
        'grace_minutes' => 15,
        'early_leave_grace_minutes' => 10,
        'break_minutes' => 30,
        'overtime_threshold_minutes' => 450,
        'work_days' => [1, 2, 3, 4, 5],
        'is_active' => true,
        'user_id' => $this->user->id,
    ]);

    ShiftAssignment::create([
        'shift_id' => $nightShift->id,
        'assignable_type' => People::class,
        'assignable_id' => $this->person->id,
        'effective_from' => '2026-06-01',
        'user_id' => $this->user->id,
    ]);

    // 2026-06-15 is Monday, 2026-06-16 is Tuesday. Clock in at Tuesday 00:10 -> 130 minutes after Monday 22:00.
    Carbon::setTestNow(Carbon::create(2026, 6, 16, 0, 10, 0, config('app.timezone')));
    $inRes = app(AttendanceClockService::class)->clockIn('MY2026STF0099');

    expect($inRes['status'])->toBe('success');
    expect($inRes['attendance']->shift_id)->toBe($nightShift->id);
    expect($inRes['attendance']->status)->toBe('Late');
    expect($inRes['attendance']->late_minutes)->toBe(130);

    Carbon::setTestNow();
});
