<?php

declare(strict_types=1);

use App\Http\Controllers\Module\EssController;
use App\Models\Attendance;
use App\Models\AttendanceRegularization;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Levels;
use App\Models\People;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\View;
use Illuminate\View\View as ConcreteView;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

function createEssUser(string $email, array $permissions): User
{
    $user = User::create([
        'name' => 'ESS Employee',
        'email' => $email,
        'password' => bcrypt('StrongP@ssw0rd123!'),
    ]);

    $role = Role::firstOrCreate(['name' => 'EssRole-'.$user->id, 'guard_name' => 'web']);
    foreach ($permissions as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        $role->givePermissionTo($perm);
    }
    $user->assignRole($role);

    return $user;
}

test('ESS routes are scoped to authenticated users linked account_user_id profile', function () {
    $hr = createEssUser('hr-ess@example.com', []);
    $employee = createEssUser('emp-ess@example.com', [
        'ess.attendance',
        'ess.leaves',
        'ess.leaves.store',
        'ess.regularizations',
        'ess.regularizations.store',
    ]);
    $unlinked = createEssUser('unlinked-ess@example.com', [
        'ess.attendance',
        'ess.leaves',
        'ess.leaves.store',
        'ess.regularizations',
        'ess.regularizations.store',
    ]);

    $level = Levels::create(['name' => 'L1', 'tag' => 'L1', 'user_id' => $hr->id]);
    $person = People::create([
        'fullname' => 'ESS Staff',
        'level_id' => $level->id,
        'user_id' => $hr->id,
        'account_user_id' => $employee->id,
        'people_no' => 'MY2026ESS0001',
    ]);

    $otherPerson = People::create([
        'fullname' => 'Other Staff',
        'level_id' => $level->id,
        'user_id' => $hr->id,
        'people_no' => 'MY2026ESS0002',
    ]);

    $ownAttendance = Attendance::create([
        'people_no' => $person->people_no,
        'clock_in' => Carbon::parse('2026-12-07 09:00:00'),
        'status' => 'Normal',
    ]);

    Attendance::create([
        'people_no' => $otherPerson->people_no,
        'clock_in' => Carbon::parse('2026-12-07 09:00:00'),
        'status' => 'Normal',
    ]);

    $leaveType = LeaveType::create([
        'name' => 'Annual Leave',
        'code' => 'AL-ESS',
        'default_days_per_year' => 14,
        'is_paid' => true,
        'requires_attachment' => false,
        'is_active' => true,
        'user_id' => $hr->id,
    ]);

    // Unlinked user cannot submit leave or regularization
    $this->actingAs($unlinked)
        ->post('/my-leaves', [
            'leave_type_id' => $leaveType->id,
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-10',
            'half_day' => 'none',
            'reason' => 'Test',
        ])
        ->assertForbidden();

    $this->actingAs($unlinked)
        ->post('/my-regularizations', [
            'target_date' => '2026-12-07',
            'requested_clock_in' => '2026-12-07 09:00:00',
            'reason' => 'Test',
        ])
        ->assertForbidden();

    // Linked employee can submit leave and regularization
    $this->actingAs($employee)
        ->post('/my-leaves', [
            'leave_type_id' => $leaveType->id,
            'start_date' => '2026-12-14',
            'end_date' => '2026-12-15',
            'half_day' => 'none',
            'reason' => 'Family vacation',
        ])
        ->assertRedirect('/my-leaves');

    expect(LeaveRequest::where('people_id', $person->id)->count())->toBe(1);

    $this->actingAs($employee)
        ->post('/my-regularizations', [
            'attendance_id' => $ownAttendance->id,
            'target_date' => '2026-12-07',
            'requested_clock_in' => '2026-12-07 09:00:00',
            'requested_clock_out' => '2026-12-07 18:00:00',
            'reason' => 'Forgot to clock out',
        ])
        ->assertRedirect('/my-regularizations');

    expect(AttendanceRegularization::where('people_id', $person->id)->count())->toBe(1);

    // Controller view data is strictly scoped to $person
    $this->actingAs($employee);
    $captured = [];
    View::shouldReceive('make')
        ->andReturnUsing(function (string $view, array $data = []) use (&$captured): ConcreteView {
            $captured[$view] = $data;

            return Mockery::mock(ConcreteView::class);
        });

    $controller = app(EssController::class);

    $controller->attendance();
    expect($captured['modules.ess.attendance']['attendances'])->toHaveCount(1)
        ->and($captured['modules.ess.attendance']['person']->id)->toBe($person->id);

    $controller->leaves();
    expect($captured['modules.ess.leaves']['leaveRequests'])->toHaveCount(1)
        ->and($captured['modules.ess.leaves']['leaveTypes'])->toHaveCount(1);

    $controller->regularizations();
    expect($captured['modules.ess.regularizations']['regularizations'])->toHaveCount(1);
});

test('active linked employee can submit clock-out-only regularization without requested_clock_in', function () {
    $hr = createEssUser('hr-clockout-ess@example.com', []);
    $employee = createEssUser('emp-clockout-ess@example.com', [
        'ess.regularizations',
        'ess.regularizations.store',
    ]);

    $level = Levels::create(['name' => 'L1', 'tag' => 'L1', 'user_id' => $hr->id]);
    $person = People::create([
        'fullname' => 'Clock Out Staff',
        'level_id' => $level->id,
        'user_id' => $hr->id,
        'account_user_id' => $employee->id,
        'people_no' => 'MY2026ESS0009',
    ]);

    $this->actingAs($employee)
        ->post('/my-regularizations', [
            'target_date' => '2026-12-08',
            'requested_clock_out' => '2026-12-08 18:15:00',
            'reason' => 'Missed clock-out punch',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/my-regularizations');

    $regularization = AttendanceRegularization::where('people_id', $person->id)->first();
    expect($regularization)->not->toBeNull()
        ->and($regularization->requested_clock_in)->toBeNull()
        ->and($regularization->requested_clock_out?->format('Y-m-d H:i:s'))->toBe('2026-12-08 18:15:00');
});
