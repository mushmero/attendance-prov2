<?php

declare(strict_types=1);

use App\Http\Controllers\Module\PayrollSummaryController;
use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Departments;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Levels;
use App\Models\People;
use App\Models\Shift;
use App\Models\ShiftAssignment;
use App\Models\User;
use App\Services\PayrollSummaryService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\View\View as ConcreteView;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

function createPayrollUser(string $email, array $permissions = []): User
{
    $user = User::create([
        'name' => 'Payroll Admin',
        'email' => $email,
        'password' => bcrypt('StrongP@ssw0rd123!'),
    ]);

    $role = Role::firstOrCreate(['name' => 'PayrollRole-'.$user->id, 'guard_name' => 'web']);
    foreach ($permissions as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        $role->givePermissionTo($perm);
    }
    $user->assignRole($role);

    return $user;
}

test('PayrollSummaryService calculates summary metrics and timesheet matrix across mixed days', function () {
    $owner = createPayrollUser('payroll-svc@example.com');
    $level = Levels::create(['name' => 'L1', 'tag' => 'L1', 'user_id' => $owner->id]);
    $dept = Departments::create(['name' => 'Ops', 'tag' => 'OPS', 'user_id' => $owner->id]);
    $branch = Branch::create(['name' => 'HQ', 'code' => 'HQ-PAY', 'timezone' => 'UTC', 'user_id' => $owner->id]);

    $person = People::create([
        'fullname' => 'Payroll Staff',
        'level_id' => $level->id,
        'department_id' => $dept->id,
        'branch_id' => $branch->id,
        'user_id' => $owner->id,
        'people_no' => 'MY2026PAY0001',
    ]);

    $shift = Shift::create([
        'name' => 'Standard',
        'code' => 'STD-PAY',
        'start_time' => '09:00:00',
        'end_time' => '18:00:00',
        'work_days' => [1, 2, 3, 4, 5],
        'is_active' => true,
        'user_id' => $owner->id,
    ]);

    ShiftAssignment::create([
        'shift_id' => $shift->id,
        'assignable_type' => People::class,
        'assignable_id' => $person->id,
        'effective_from' => '2026-12-01',
        'user_id' => $owner->id,
    ]);

    // Holiday on Friday 2026-12-11
    Holiday::create([
        'name' => 'Sultan Birthday',
        'holiday_date' => '2026-12-11',
        'is_recurring' => false,
        'is_paid' => true,
        'user_id' => $owner->id,
    ]);

    // Mon 2026-12-07: Normal + 60m OT
    Attendance::create([
        'people_no' => $person->people_no,
        'shift_id' => $shift->id,
        'clock_in' => Carbon::parse('2026-12-07 09:00:00'),
        'clock_out' => Carbon::parse('2026-12-07 19:00:00'),
        'late_minutes' => 0,
        'early_leave_minutes' => 0,
        'worked_minutes' => 540,
        'overtime_minutes' => 60,
        'status' => 'Normal',
    ]);

    // Tue 2026-12-08: Late 30m, early leave 15m
    Attendance::create([
        'people_no' => $person->people_no,
        'shift_id' => $shift->id,
        'clock_in' => Carbon::parse('2026-12-08 09:30:00'),
        'clock_out' => Carbon::parse('2026-12-08 17:45:00'),
        'late_minutes' => 30,
        'early_leave_minutes' => 15,
        'worked_minutes' => 435,
        'overtime_minutes' => 0,
        'status' => 'Late',
    ]);

    // Wed 2026-12-09: Absent
    Attendance::create([
        'people_no' => $person->people_no,
        'shift_id' => $shift->id,
        'scheduled_in' => Carbon::parse('2026-12-09 09:00:00'),
        'scheduled_out' => Carbon::parse('2026-12-09 18:00:00'),
        'clock_in' => null,
        'clock_out' => null,
        'status' => 'Absent',
    ]);

    // Thu 2026-12-10: Approved Paid Leave
    $paidLeaveType = LeaveType::create([
        'name' => 'Annual',
        'code' => 'AL-PAY',
        'default_days_per_year' => 10,
        'is_paid' => true,
        'is_active' => true,
        'user_id' => $owner->id,
    ]);

    LeaveRequest::create([
        'people_id' => $person->id,
        'leave_type_id' => $paidLeaveType->id,
        'start_date' => '2026-12-10',
        'end_date' => '2026-12-10',
        'half_day' => 'none',
        'total_days' => 1,
        'reason' => 'Rest',
        'status' => LeaveRequest::STATUS_APPROVED,
        'user_id' => $owner->id,
    ]);

    $service = app(PayrollSummaryService::class);
    $from = Carbon::parse('2026-12-07');
    $to = Carbon::parse('2026-12-11');

    $summary = $service->summarize($from, $to, $owner->id);
    expect($summary)->toHaveCount(1);

    $row = $summary->first();
    expect($row['scheduled_days'])->toBe(4) // Mon-Thu (Fri is Holiday)
        ->and($row['present_days'])->toBe(2)
        ->and($row['late_count'])->toBe(1)
        ->and($row['late_minutes'])->toBe(30)
        ->and($row['early_leave_minutes'])->toBe(15)
        ->and($row['absent_days'])->toBe(1)
        ->and($row['paid_leave_days'])->toBe(1.0)
        ->and($row['unpaid_leave_days'])->toBe(0.0)
        ->and($row['worked_hours'])->toBe(16.25)
        ->and($row['overtime_hours'])->toBe(1.0);

    $matrix = $service->timesheetMatrix($from, $to, $owner->id);
    expect($matrix['dates'])->toBe(['2026-12-07', '2026-12-08', '2026-12-09', '2026-12-10', '2026-12-11'])
        ->and($matrix['rows'][0]['cells'])->toBe([
            '2026-12-07' => 'P',
            '2026-12-08' => 'L',
            '2026-12-09' => 'A',
            '2026-12-10' => 'LV',
            '2026-12-11' => 'H',
        ]);
});

test('payroll summary controller index and export work with permissions', function () {
    $owner = createPayrollUser('payroll-ctrl@example.com', ['payroll_summary', 'payroll_summary.export']);
    $level = Levels::create(['name' => 'L1', 'tag' => 'L1', 'user_id' => $owner->id]);

    People::create([
        'fullname' => '=SUM(1+1) Formula Staff',
        'level_id' => $level->id,
        'user_id' => $owner->id,
        'people_no' => 'MY2026EXP0001',
    ]);

    $this->actingAs($owner)
        ->post('/payroll_summary/export', [
            'from_date' => '2026-12-01',
            'to_date' => '2026-12-31',
        ])
        ->assertOk()
        ->assertHeader('content-disposition');

    $captured = [];
    View::shouldReceive('make')
        ->andReturnUsing(function (string $view, array $data = []) use (&$captured): ConcreteView {
            $captured[$view] = $data;

            return Mockery::mock(ConcreteView::class);
        });

    app(PayrollSummaryController::class)->index(Request::create('/payroll_summary', 'GET', [
        'from_date' => '2026-12-01',
        'to_date' => '2026-12-31',
    ]));

    expect($captured)->toHaveKey('modules.payroll_summary.index')
        ->and($captured['modules.payroll_summary.index']['summary'])->toHaveCount(1)
        ->and($captured['modules.payroll_summary.index'])->toHaveKeys(['matrix', 'fromDate', 'toDate', 'departments', 'branches']);
});

test('payroll summary rejects date ranges exceeding 93 days on to_date', function () {
    $owner = createPayrollUser('payroll-range@example.com', ['payroll_summary', 'payroll_summary.export']);

    $this->actingAs($owner)
        ->get('/payroll_summary?from_date=2026-01-01&to_date=2026-04-05')
        ->assertSessionHasErrors('to_date');

    $this->actingAs($owner)
        ->post('/payroll_summary/export', [
            'from_date' => '2026-01-01',
            'to_date' => '2026-04-05',
        ])
        ->assertSessionHasErrors('to_date');
});
