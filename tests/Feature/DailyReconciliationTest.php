<?php

declare(strict_types=1);

use App\Models\Attendance;
use App\Models\Departments;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Levels;
use App\Models\People;
use App\Models\Shift;
use App\Models\ShiftAssignment;
use App\Models\Units;
use App\Models\User;
use Carbon\Carbon;

test('attendance:reconcile-daily marks open punches Incomplete and creates Absent or On Leave rows', function () {
    $owner = User::create([
        'name' => 'Reconcile Admin',
        'email' => 'reconcile@example.com',
        'password' => bcrypt('StrongP@ssw0rd123!'),
    ]);

    $dept = Departments::create(['name' => 'Sales', 'tag' => 'SLS', 'user_id' => $owner->id]);
    $unit = Units::create(['name' => 'Field', 'tag' => 'FLD', 'user_id' => $owner->id]);
    $level = Levels::create(['name' => 'Exec', 'tag' => 'EXC', 'user_id' => $owner->id]);

    $shift = Shift::create([
        'name' => 'Standard Shift',
        'code' => 'STD-REC',
        'start_time' => '09:00:00',
        'end_time' => '18:00:00',
        'is_overnight' => false,
        'grace_minutes' => 15,
        'early_leave_grace_minutes' => 0,
        'break_minutes' => 60,
        'overtime_threshold_minutes' => 480,
        'work_days' => [1, 2, 3, 4, 5],
        'is_active' => true,
        'user_id' => $owner->id,
    ]);

    // Person 1: Open punch (should become Incomplete)
    $p1 = People::create([
        'fullname' => 'Person One',
        'level_id' => $level->id,
        'department_id' => $dept->id,
        'unit_id' => $unit->id,
        'user_id' => $owner->id,
        'people_no' => 'MY2026SLS0001',
    ]);
    Attendance::create([
        'people_no' => $p1->people_no,
        'shift_id' => $shift->id,
        'scheduled_in' => Carbon::parse('2026-12-07 09:00:00'),
        'scheduled_out' => Carbon::parse('2026-12-07 18:00:00'),
        'clock_in' => Carbon::parse('2026-12-07 08:55:00'),
        'clock_out' => null,
        'status' => 'Normal',
    ]);

    // Person 2: Approved leave on 2026-12-07 (should become On Leave)
    $p2 = People::create([
        'fullname' => 'Person Two',
        'level_id' => $level->id,
        'department_id' => $dept->id,
        'unit_id' => $unit->id,
        'user_id' => $owner->id,
        'people_no' => 'MY2026SLS0002',
    ]);
    $leaveType = LeaveType::create([
        'name' => 'Annual',
        'code' => 'AL-REC',
        'default_days_per_year' => 10,
        'is_paid' => true,
        'requires_attachment' => false,
        'is_active' => true,
        'user_id' => $owner->id,
    ]);
    LeaveRequest::create([
        'people_id' => $p2->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => '2026-12-07',
        'end_date' => '2026-12-07',
        'half_day' => 'none',
        'total_days' => 1,
        'reason' => 'Approved day off',
        'status' => LeaveRequest::STATUS_APPROVED,
        'user_id' => $owner->id,
    ]);

    // Person 3: No punch, no leave (should become Absent)
    $p3 = People::create([
        'fullname' => 'Person Three',
        'level_id' => $level->id,
        'department_id' => $dept->id,
        'unit_id' => $unit->id,
        'user_id' => $owner->id,
        'people_no' => 'MY2026SLS0003',
    ]);

    ShiftAssignment::create([
        'shift_id' => $shift->id,
        'assignable_type' => Departments::class,
        'assignable_id' => $dept->id,
        'effective_from' => '2026-12-01',
        'user_id' => $owner->id,
    ]);

    // Test at 2026-12-07 23:55:00 (Monday)
    Carbon::setTestNow(Carbon::parse('2026-12-07 23:55:00'));

    $this->artisan('attendance:reconcile-daily', ['--date' => '2026-12-07'])
        ->assertExitCode(0);

    expect(Attendance::where('people_no', $p1->people_no)->first()->status)->toBe('Incomplete');
    expect(Attendance::where('people_no', $p2->people_no)->first()->status)->toBe('On Leave');
    expect(Attendance::where('people_no', $p3->people_no)->first()->status)->toBe('Absent');

    Carbon::setTestNow();
});

test('attendance:reconcile-daily skips holidays and non-workdays', function () {
    $owner = User::create([
        'name' => 'Holiday Reconcile',
        'email' => 'reconcile-hol@example.com',
        'password' => bcrypt('StrongP@ssw0rd123!'),
    ]);

    $dept = Departments::create(['name' => 'Ops', 'tag' => 'OPS', 'user_id' => $owner->id]);
    $unit = Units::create(['name' => 'Core', 'tag' => 'COR', 'user_id' => $owner->id]);
    $level = Levels::create(['name' => 'Staff', 'tag' => 'STF', 'user_id' => $owner->id]);

    $shift = Shift::create([
        'name' => 'Weekday Shift',
        'code' => 'WK-REC',
        'start_time' => '09:00:00',
        'end_time' => '18:00:00',
        'work_days' => [1, 2, 3, 4, 5],
        'is_active' => true,
        'user_id' => $owner->id,
    ]);

    $person = People::create([
        'fullname' => 'Holiday Person',
        'level_id' => $level->id,
        'department_id' => $dept->id,
        'unit_id' => $unit->id,
        'user_id' => $owner->id,
        'people_no' => 'MY2026OPS0099',
    ]);

    Holiday::create([
        'name' => 'Founders Day',
        'holiday_date' => '2026-12-08',
        'is_recurring' => false,
        'is_paid' => true,
        'user_id' => $owner->id,
    ]);

    // 2026-12-08 is Tuesday (holiday), 2026-12-06 is Sunday (non-workday)
    $this->artisan('attendance:reconcile-daily', ['--date' => '2026-12-08'])->assertExitCode(0);
    $this->artisan('attendance:reconcile-daily', ['--date' => '2026-12-06'])->assertExitCode(0);

    expect(Attendance::where('people_no', $person->people_no)->count())->toBe(0);
});
