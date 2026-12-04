<?php

declare(strict_types=1);

use App\Models\Attendance;
use App\Models\Departments;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Levels;
use App\Models\People;
use App\Models\Units;
use App\Models\User;
use App\Services\LeaveService;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

function createLeaveUser(string $email, array $permissions): User
{
    $user = User::create([
        'name' => 'User '.$email,
        'email' => $email,
        'password' => bcrypt('StrongP@ssw0rd123!'),
    ]);

    $role = Role::firstOrCreate(['name' => 'Role-'.$email, 'guard_name' => 'web']);
    foreach ($permissions as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        $role->givePermissionTo($perm);
    }
    $user->assignRole($role);

    return $user;
}

function createLeavePerson(User $owner, string $peopleNo = 'MY2026HR0001'): People
{
    $dept = Departments::create(['name' => 'HR', 'tag' => 'HR', 'user_id' => $owner->id]);
    $unit = Units::create(['name' => 'People', 'tag' => 'PPL', 'user_id' => $owner->id]);
    $level = Levels::create(['name' => 'Staff', 'tag' => 'STF', 'user_id' => $owner->id]);

    return People::create([
        'fullname' => 'Amina Karim',
        'level_id' => $level->id,
        'department_id' => $dept->id,
        'unit_id' => $unit->id,
        'user_id' => $owner->id,
        'people_no' => $peopleNo,
    ]);
}

test('LeaveTypeRequest normalizes code and enforces uniqueness', function () {
    $owner = createLeaveUser('leavetype-owner@example.com', [
        'leave_types.store',
        'leave_types.update',
        'leave_types.delete',
    ]);

    $this->actingAs($owner)
        ->post('/leave_types', [
            'name' => 'Annual Leave',
            'code' => ' al ',
            'default_days_per_year' => 14,
            'is_paid' => 1,
            'is_active' => 1,
        ])
        ->assertRedirect('/leave_types');

    $leaveType = LeaveType::where('code', 'AL')->first();
    expect($leaveType)->not->toBeNull();
    expect((float) $leaveType->default_days_per_year)->toBe(14.0);
    expect($leaveType->requires_attachment)->toBeFalse();

    $this->actingAs($owner)
        ->post('/leave_types', [
            'name' => 'Duplicate Annual',
            'code' => 'al',
            'default_days_per_year' => 10,
        ])
        ->assertStatus(302)
        ->assertSessionHasErrors('code');
});

test('LeaveService calculates total days, prevents overlaps, and enforces balance', function () {
    $owner = createLeaveUser('leavesvc@example.com', []);
    $person = createLeavePerson($owner);

    $leaveType = LeaveType::create([
        'name' => 'Annual Leave',
        'code' => 'AL-SVC',
        'default_days_per_year' => 3,
        'is_paid' => true,
        'requires_attachment' => false,
        'is_active' => true,
        'user_id' => $owner->id,
    ]);

    $service = app(LeaveService::class);

    // Half-day request = 0.5 days
    $halfDayReq = $service->submit(
        person: $person,
        leaveType: $leaveType,
        startDate: Carbon::parse('2026-12-10'),
        endDate: Carbon::parse('2026-12-10'),
        halfDay: 'am',
        reason: 'Morning errand',
        userId: $owner->id,
    );
    expect((float) $halfDayReq->total_days)->toBe(0.5);

    // Overlapping date should throw DomainException
    expect(fn () => $service->submit(
        person: $person,
        leaveType: $leaveType,
        startDate: Carbon::parse('2026-12-10'),
        endDate: Carbon::parse('2026-12-11'),
        halfDay: 'none',
        reason: 'Overlap test',
        userId: $owner->id,
    ))->toThrow(DomainException::class);

    // Exceeding balance (5 days > 3 entitled) should throw DomainException
    expect(fn () => $service->submit(
        person: $person,
        leaveType: $leaveType,
        startDate: Carbon::parse('2026-12-15'),
        endDate: Carbon::parse('2026-12-19'),
        halfDay: 'none',
        reason: 'Too many days',
        userId: $owner->id,
    ))->toThrow(DomainException::class);
});

test('approving and cancelling leave atomically updates balance and attendance rows', function () {
    $owner = createLeaveUser('leave-approve@example.com', [
        'leave_requests.approve',
        'leave_requests.cancel',
        'leave_requests.reject',
    ]);
    $person = createLeavePerson($owner, 'MY2026HR0002');

    $leaveType = LeaveType::create([
        'name' => 'Annual Leave',
        'code' => 'AL-APP',
        'default_days_per_year' => 10,
        'is_paid' => true,
        'requires_attachment' => false,
        'is_active' => true,
        'user_id' => $owner->id,
    ]);

    // Existing Absent row on 2026-12-15
    $absentRow = Attendance::create([
        'people_no' => $person->people_no,
        'scheduled_in' => Carbon::parse('2026-12-15 09:00:00'),
        'scheduled_out' => Carbon::parse('2026-12-15 18:00:00'),
        'clock_in' => null,
        'clock_out' => null,
        'status' => 'Absent',
    ]);

    $service = app(LeaveService::class);
    $leaveRequest = $service->submit(
        person: $person,
        leaveType: $leaveType,
        startDate: Carbon::parse('2026-12-15'),
        endDate: Carbon::parse('2026-12-16'),
        halfDay: 'none',
        reason: 'Family trip',
        userId: $owner->id,
    );

    $this->actingAs($owner)
        ->post("/leave_requests/{$leaveRequest->id}/approve", ['review_notes' => 'Approved'])
        ->assertRedirect("/leave_requests/{$leaveRequest->id}/show");

    $leaveRequest->refresh();
    $balance = LeaveBalance::where('people_id', $person->id)
        ->where('leave_type_id', $leaveType->id)
        ->where('year', 2026)
        ->firstOrFail();

    expect($leaveRequest->status)->toBe('approved');
    expect($leaveRequest->reviewed_by)->toBe($owner->id);
    expect((float) $balance->used_days)->toBe(2.0);
    expect($balance->remainingDays())->toBe(8.0);

    // Absent row updated to On Leave, and second day created as On Leave
    expect($absentRow->fresh()->status)->toBe('On Leave');
    $day2Row = Attendance::where('people_no', $person->people_no)
        ->whereDate('scheduled_in', '2026-12-16')
        ->first();
    expect($day2Row)->not->toBeNull();
    expect($day2Row->status)->toBe('On Leave');

    // Cancelling approved leave restores used_days and clears synthetic On Leave rows
    $this->actingAs($owner)
        ->post("/leave_requests/{$leaveRequest->id}/cancel", ['review_notes' => 'Plans changed'])
        ->assertRedirect("/leave_requests/{$leaveRequest->id}/show");

    expect($leaveRequest->fresh()->status)->toBe('cancelled');
    expect((float) $balance->fresh()->used_days)->toBe(0.0);
    expect(Attendance::where('people_no', $person->people_no)->where('status', 'On Leave')->count())->toBe(0);
});

test('leave attachment download enforces private disk, permission, and IDOR protection', function () {
    Storage::fake('local');

    $owner = createLeaveUser('leave-att-owner@example.com', [
        'leave_requests.store',
        'leave_requests.attachment',
    ]);
    $noPermUser = createLeaveUser('leave-att-noperm@example.com', ['home']);
    $otherUser = createLeaveUser('leave-att-other@example.com', ['leave_requests.attachment']);

    $person = createLeavePerson($owner, 'MY2026HR0003');

    $leaveType = LeaveType::create([
        'name' => 'Medical Leave',
        'code' => 'MC',
        'default_days_per_year' => 14,
        'is_paid' => true,
        'requires_attachment' => true,
        'is_active' => true,
        'user_id' => $owner->id,
    ]);

    $file = UploadedFile::fake()->create('mc.pdf', 120, 'application/pdf');

    $this->actingAs($owner)
        ->post('/leave_requests', [
            'people_id' => $person->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => '2026-12-20',
            'end_date' => '2026-12-20',
            'half_day' => 'none',
            'reason' => 'Fever',
            'attachment' => $file,
        ])
        ->assertRedirect('/leave_requests');

    $leaveRequest = LeaveRequest::firstOrFail();
    expect($leaveRequest->attachment_path)->not->toBeNull();
    Storage::disk('local')->assertExists($leaveRequest->attachment_path);

    // Unauthorized user without permission gets 403
    $this->actingAs($noPermUser)
        ->get("/leave_requests/{$leaveRequest->id}/attachment")
        ->assertStatus(403);

    // Another user with permission cannot download someone else's attachment (IDOR -> 404)
    $this->actingAs($otherUser)
        ->get("/leave_requests/{$leaveRequest->id}/attachment")
        ->assertStatus(404);

    // Non-manager without leave_requests.approve cannot approve
    $this->actingAs($noPermUser)
        ->post("/leave_requests/{$leaveRequest->id}/approve")
        ->assertStatus(403);

    // Owner can download
    $this->actingAs($owner)
        ->get("/leave_requests/{$leaveRequest->id}/attachment")
        ->assertOk();
});

test('HomeController passes absentToday and pendingApprovals counts without breaking callouts', function () {
    $owner = createLeaveUser('home-tier2@example.com', ['home']);
    $person = createLeavePerson($owner, 'MY2026HR0004');

    $leaveType = LeaveType::create([
        'name' => 'Annual',
        'code' => 'AL-HOME',
        'default_days_per_year' => 10,
        'is_paid' => true,
        'requires_attachment' => false,
        'is_active' => true,
        'user_id' => $owner->id,
    ]);

    Attendance::create([
        'people_no' => $person->people_no,
        'scheduled_in' => Carbon::today()->setTime(9, 0),
        'scheduled_out' => Carbon::today()->setTime(18, 0),
        'status' => 'Absent',
    ]);

    LeaveRequest::create([
        'people_id' => $person->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => Carbon::today()->toDateString(),
        'end_date' => Carbon::today()->toDateString(),
        'half_day' => 'none',
        'total_days' => 1,
        'reason' => 'Pending leave',
        'status' => LeaveRequest::STATUS_PENDING,
        'user_id' => $owner->id,
    ]);

    $response = $this->actingAs($owner)->get('/home');
    $response->assertOk();
    expect($response->viewData('absentToday'))->toBe(1);
    expect($response->viewData('pendingApprovals'))->toBe(1);
    expect(count($response->viewData('callouts')))->toBe(4);
});
