<?php

declare(strict_types=1);

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Departments;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Levels;
use App\Models\People;
use App\Models\Shift;
use App\Models\ShiftAssignment;
use App\Models\Units;
use App\Models\User;
use App\Services\AttendanceClockService;
use App\Services\DailyReconciliationService;
use Carbon\Carbon;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

function createTier4OrgUser(string $email, array $permissions = [], ?string $roleName = null): User
{
    $user = User::create([
        'name' => 'Org User',
        'email' => $email,
        'password' => bcrypt('StrongP@ssw0rd123!'),
    ]);

    $role = Role::firstOrCreate(['name' => $roleName ?? 'Tier4Role-'.$user->id, 'guard_name' => 'web']);
    foreach ($permissions as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        $role->givePermissionTo($perm);
    }
    $user->assignRole($role);

    return $user;
}

test('branches CRUD normalizes code, validates timezone, and enforces ownership', function () {
    $perms = ['branches', 'branches.store', 'branches.update', 'branches.delete'];
    $owner = createTier4OrgUser('branch-owner@example.com', $perms);
    $other = createTier4OrgUser('branch-other@example.com', $perms);

    $this->actingAs($owner)
        ->post('/branches', [
            'name' => 'Kuala Lumpur HQ',
            'code' => '  kl-hq ',
            'address' => '123 Jalan Ampang',
            'timezone' => 'Asia/Kuala_Lumpur',
            'latitude' => 3.1579,
            'longitude' => 101.7116,
            'geofence_radius_meters' => 200,
            'is_active' => '1',
        ])
        ->assertRedirect('/branches');

    $branch = Branch::where('code', 'KL-HQ')->first();
    expect($branch)->not->toBeNull()
        ->and($branch->timezone)->toBe('Asia/Kuala_Lumpur')
        ->and($branch->hasGeofence())->toBeTrue();

    // Invalid timezone rejected
    $this->actingAs($owner)
        ->post('/branches', [
            'name' => 'Bad Branch',
            'code' => 'BAD-TZ',
            'timezone' => 'Mars/Olympus',
        ])
        ->assertSessionHasErrors('timezone');

    // Other user cannot update or delete owner's branch
    $this->actingAs($other)
        ->put("/branches/{$branch->id}", [
            'name' => 'Hijacked',
            'code' => 'KL-HQ',
            'timezone' => 'UTC',
        ])
        ->assertNotFound();

    $this->actingAs($other)
        ->delete("/branches/{$branch->id}")
        ->assertNotFound();

    // Owner can update and delete
    $this->actingAs($owner)
        ->put("/branches/{$branch->id}", [
            'name' => 'KL HQ Updated',
            'code' => 'kl-hq',
            'timezone' => 'Asia/Kuala_Lumpur',
            'is_active' => '0',
        ])
        ->assertRedirect('/branches');

    expect($branch->fresh()->name)->toBe('KL HQ Updated')
        ->and($branch->fresh()->is_active)->toBeFalse();

    $this->actingAs($owner)
        ->delete("/branches/{$branch->id}")
        ->assertRedirect('/branches');

    expect(Branch::find($branch->id))->toBeNull();
});

test('people org hierarchy fields persist and prevent self-supervision', function () {
    $owner = createTier4OrgUser('people-org@example.com', ['people.store', 'people.update']);
    $staffAccount = createTier4OrgUser('staff-acct@example.com');

    $level = Levels::create(['name' => 'L1', 'tag' => 'L1', 'user_id' => $owner->id]);
    $dept = Departments::create(['name' => 'Engineering', 'tag' => 'ENG', 'user_id' => $owner->id]);
    $unit = Units::create(['name' => 'Backend', 'tag' => 'BE', 'user_id' => $owner->id]);
    $branch = Branch::create(['name' => 'HQ', 'code' => 'HQ-ORG', 'timezone' => 'UTC', 'user_id' => $owner->id]);

    $manager = People::create([
        'fullname' => 'Manager One',
        'level_id' => $level->id,
        'department_id' => $dept->id,
        'unit_id' => $unit->id,
        'user_id' => $owner->id,
        'people_no' => 'MY2026ENG0001',
    ]);

    $this->actingAs($owner)
        ->post('/people', [
            'fullname' => 'Subordinate Staff',
            'level' => $level->id,
            'department' => $dept->id,
            'unit' => $unit->id,
            'branch_id' => $branch->id,
            'supervisor_id' => $manager->id,
            'account_user_id' => $staffAccount->id,
            'employment_status' => People::STATUS_PROBATION,
            'joined_at' => '2026-11-01',
        ])
        ->assertRedirect();

    $subordinate = People::where('account_user_id', $staffAccount->id)->first();
    expect($subordinate)->not->toBeNull()
        ->and($subordinate->branch_id)->toBe($branch->id)
        ->and($subordinate->supervisor_id)->toBe($manager->id)
        ->and($subordinate->employment_status)->toBe(People::STATUS_PROBATION)
        ->and($staffAccount->fresh()->peopleProfile?->id)->toBe($subordinate->id);

    // Self-supervision rejected
    $this->actingAs($owner)
        ->put("/people/{$subordinate->id}", [
            'fullname' => 'Subordinate Staff',
            'level' => $level->id,
            'supervisor_id' => $subordinate->id,
        ])
        ->assertSessionHasErrors('supervisor_id');
});

test('suspended and resigned staff are blocked from clock-in and skipped by daily reconciliation', function () {
    $owner = createTier4OrgUser('guard-owner@example.com');
    $level = Levels::create(['name' => 'L1', 'tag' => 'L1', 'user_id' => $owner->id]);

    $suspended = People::create([
        'fullname' => 'Suspended Staff',
        'level_id' => $level->id,
        'user_id' => $owner->id,
        'people_no' => 'MY2026SUS0001',
        'employment_status' => People::STATUS_SUSPENDED,
    ]);

    $resigned = People::create([
        'fullname' => 'Resigned Staff',
        'level_id' => $level->id,
        'user_id' => $owner->id,
        'people_no' => 'MY2026RES0001',
        'employment_status' => People::STATUS_RESIGNED,
    ]);

    $shift = Shift::create([
        'name' => 'Day',
        'code' => 'DAY-GUARD',
        'start_time' => '09:00:00',
        'end_time' => '18:00:00',
        'work_days' => [1, 2, 3, 4, 5, 6, 7],
        'is_active' => true,
        'user_id' => $owner->id,
    ]);

    ShiftAssignment::create([
        'shift_id' => $shift->id,
        'assignable_type' => People::class,
        'assignable_id' => $resigned->id,
        'effective_from' => '2026-12-01',
        'user_id' => $owner->id,
    ]);

    $clockService = app(AttendanceClockService::class);
    $res1 = $clockService->clockIn($suspended->people_no);
    $res2 = $clockService->punch($resigned->people_no, 'in');

    expect($res1['status'])->toBe('error')
        ->and($res1['message'])->toBe('Staff account is not active for clock-in.')
        ->and($res2['status'])->toBe('error')
        ->and($res2['message'])->toBe('Staff account is not active for clock-in.');

    app(DailyReconciliationService::class)->reconcile(Carbon::parse('2026-12-07'));

    expect(Attendance::whereIn('people_no', [$suspended->people_no, $resigned->people_no])->count())->toBe(0);
});

test('supervisor policy grants team access to subordinates and leave requests while blocking outsiders', function () {
    $hr = createTier4OrgUser('hr-policy@example.com', ['people.show', 'leave_requests.approve']);
    $managerUser = createTier4OrgUser('mgr-policy@example.com', ['people.show', 'leave_requests.approve']);
    $outsider = createTier4OrgUser('outsider-policy@example.com', ['people.show', 'leave_requests.approve']);
    $superadmin = createTier4OrgUser('superadmin-policy@example.com', ['people.show', 'leave_requests.approve'], 'Superadmin');

    $level = Levels::create(['name' => 'L1', 'tag' => 'L1', 'user_id' => $hr->id]);

    $managerPerson = People::create([
        'fullname' => 'Team Manager',
        'level_id' => $level->id,
        'user_id' => $hr->id,
        'account_user_id' => $managerUser->id,
        'people_no' => 'MY2026MGR0001',
    ]);

    $subordinate = People::create([
        'fullname' => 'Team Member',
        'level_id' => $level->id,
        'user_id' => $hr->id,
        'supervisor_id' => $managerPerson->id,
        'people_no' => 'MY2026SUB0001',
    ]);

    $leaveType = LeaveType::create([
        'name' => 'Annual',
        'code' => 'AL-POL',
        'default_days_per_year' => 12,
        'is_paid' => true,
        'is_active' => true,
        'user_id' => $hr->id,
    ]);

    $leaveRequest = LeaveRequest::create([
        'people_id' => $subordinate->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => '2026-12-21',
        'end_date' => '2026-12-21',
        'half_day' => 'none',
        'total_days' => 1,
        'reason' => 'Personal',
        'status' => LeaveRequest::STATUS_PENDING,
        'user_id' => $hr->id,
    ]);

    // Outsider gets 404
    $this->actingAs($outsider)
        ->post("/leave_requests/{$leaveRequest->id}/approve")
        ->assertNotFound();

    // Supervisor can approve subordinate's leave request
    $this->actingAs($managerUser)
        ->post("/leave_requests/{$leaveRequest->id}/approve", ['review_notes' => 'Approved by manager'])
        ->assertRedirect("/leave_requests/{$leaveRequest->id}/show");

    expect($leaveRequest->fresh()->status)->toBe(LeaveRequest::STATUS_APPROVED);

    // Superadmin policy allows viewing any person
    expect($superadmin->can('view', $subordinate))->toBeTrue()
        ->and($managerUser->can('view', $subordinate))->toBeTrue()
        ->and($outsider->can('view', $subordinate))->toBeFalse();
});

test('mobile API prioritizes account_user_id over creator user_id', function () {
    $hr = createTier4OrgUser('hr-mobile@example.com');
    $employeeUser = createTier4OrgUser('emp-mobile@example.com');
    $level = Levels::create(['name' => 'L1', 'tag' => 'L1', 'user_id' => $hr->id]);

    $person = People::create([
        'fullname' => 'Mobile Linked Staff',
        'level_id' => $level->id,
        'user_id' => $hr->id,
        'account_user_id' => $employeeUser->id,
        'people_no' => 'MY2026MOB0001',
    ]);

    $token = $employeeUser->createToken('iphone')->plainTextToken;

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/mobile/attendance')
        ->assertOk()
        ->assertJsonPath('person.people_no', $person->people_no);
});

test('non-superadmin cannot link a Superadmin user to a People record via account_user_id', function () {
    $nonSuperadmin = createTier4OrgUser('non-super-link@example.com', ['people.store', 'people.update']);
    $superadmin = createTier4OrgUser('super-link-target@example.com', [], 'Superadmin');
    $level = Levels::create(['name' => 'L1', 'tag' => 'L1', 'user_id' => $nonSuperadmin->id]);

    $this->actingAs($nonSuperadmin)
        ->post('/people', [
            'fullname' => 'Blocked Superadmin Link',
            'level' => $level->id,
            'account_user_id' => $superadmin->id,
        ])
        ->assertSessionHasErrors('account_user_id');

    expect(People::where('account_user_id', $superadmin->id)->exists())->toBeFalse();
});
