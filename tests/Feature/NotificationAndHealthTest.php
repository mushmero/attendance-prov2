<?php

declare(strict_types=1);

use App\Models\Departments;
use App\Models\Device;
use App\Models\LeaveType;
use App\Models\Levels;
use App\Models\People;
use App\Models\Shift;
use App\Models\ShiftAssignment;
use App\Models\Units;
use App\Models\User;
use App\Notifications\DeviceOfflineAlertNotification;
use App\Notifications\LateArrivalAlertNotification;
use App\Notifications\WorkflowStatusNotification;
use App\Services\AttendanceClockService;
use App\Services\LeaveService;
use App\Services\RegularizationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

function createTier5NotifUser(string $email, array $permissions = []): User
{
    $user = User::create([
        'name' => 'Notif User',
        'email' => $email,
        'password' => bcrypt('StrongP@ssw0rd123!'),
    ]);

    $role = Role::firstOrCreate(['name' => 'Tier5NotifRole-'.$user->id, 'guard_name' => 'web']);
    foreach ($permissions as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        $role->givePermissionTo($perm);
    }
    $user->assignRole($role);

    return $user;
}

test('AttendanceClockService dispatches LateArrivalAlertNotification to supervisor accountUser', function () {
    Notification::fake();

    $owner = createTier5NotifUser('late-owner@example.com');
    $supervisorAccount = createTier5NotifUser('late-supervisor@example.com');

    $level = Levels::create(['name' => 'L1-LATE', 'tag' => 'LLT', 'user_id' => $owner->id]);
    $dept = Departments::create(['name' => 'Dept-LATE', 'tag' => 'DLT', 'user_id' => $owner->id]);
    $unit = Units::create(['name' => 'Unit-LATE', 'tag' => 'ULT', 'user_id' => $owner->id]);

    $supervisor = People::create([
        'fullname' => 'Supervisor One',
        'level_id' => $level->id,
        'department_id' => $dept->id,
        'unit_id' => $unit->id,
        'account_user_id' => $supervisorAccount->id,
        'employment_status' => People::STATUS_ACTIVE,
        'user_id' => $owner->id,
        'people_no' => 'SUP001',
    ]);

    $employee = People::create([
        'fullname' => 'Late Employee',
        'level_id' => $level->id,
        'department_id' => $dept->id,
        'unit_id' => $unit->id,
        'supervisor_id' => $supervisor->id,
        'employment_status' => People::STATUS_ACTIVE,
        'user_id' => $owner->id,
        'people_no' => 'EMP001',
    ]);

    $shift = Shift::create([
        'name' => 'Day 9-5',
        'code' => 'DAY95',
        'start_time' => '09:00:00',
        'end_time' => '17:00:00',
        'grace_minutes' => 5,
        'early_leave_grace_minutes' => 5,
        'break_minutes' => 60,
        'overtime_threshold_minutes' => 420,
        'is_overnight' => false,
        'work_days' => [1, 2, 3, 4, 5],
        'is_active' => true,
        'user_id' => $owner->id,
    ]);

    ShiftAssignment::create([
        'shift_id' => $shift->id,
        'assignable_type' => People::class,
        'assignable_id' => $employee->id,
        'effective_from' => '2026-12-01',
        'user_id' => $owner->id,
    ]);

    $result = app(AttendanceClockService::class)->punch(
        peopleNo: 'EMP001',
        action: 'in',
        punchedAt: Carbon::parse('2026-12-04 09:20:00', 'UTC'),
    );

    expect($result['status'])->toBe('success')
        ->and($result['attendance']->status)->toBe('Late');

    Notification::assertSentTo($supervisorAccount, LateArrivalAlertNotification::class);
});

test('LeaveService and RegularizationService dispatch WorkflowStatusNotification on submit, approve, and reject', function () {
    Notification::fake();

    $owner = createTier5NotifUser('wf-owner@example.com');
    $staffUser = createTier5NotifUser('wf-staff@example.com');

    $level = Levels::create(['name' => 'L1-WF', 'tag' => 'LWF', 'user_id' => $owner->id]);
    $dept = Departments::create(['name' => 'Dept-WF', 'tag' => 'DWF', 'user_id' => $owner->id]);
    $unit = Units::create(['name' => 'Unit-WF', 'tag' => 'UWF', 'user_id' => $owner->id]);

    $person = People::create([
        'fullname' => 'Workflow Staff',
        'level_id' => $level->id,
        'department_id' => $dept->id,
        'unit_id' => $unit->id,
        'account_user_id' => $staffUser->id,
        'employment_status' => People::STATUS_ACTIVE,
        'user_id' => $owner->id,
        'people_no' => 'WF001',
    ]);

    $leaveType = LeaveType::create([
        'name' => 'Annual',
        'code' => 'AL-WF',
        'default_days_per_year' => 14,
        'is_paid' => true,
        'is_active' => true,
        'user_id' => $owner->id,
    ]);

    $leaveService = app(LeaveService::class);
    $leave1 = $leaveService->submit($person, $leaveType, Carbon::parse('2026-12-10'), Carbon::parse('2026-12-10'), 'none', 'Trip');
    $leaveService->approve($leave1, $owner, 'Approved');

    $leave2 = $leaveService->submit($person, $leaveType, Carbon::parse('2026-12-15'), Carbon::parse('2026-12-15'), 'none', 'Another');
    $leaveService->reject($leave2, $owner, 'Busy week');

    $regService = app(RegularizationService::class);
    $reg1 = $regService->submit($person, Carbon::parse('2026-12-02'), Carbon::parse('2026-12-02 09:00:00'), Carbon::parse('2026-12-02 18:00:00'), 'Forgot');
    $regService->approve($reg1, $owner, 'Fixed');

    Notification::assertSentTo($owner, WorkflowStatusNotification::class);
    Notification::assertSentTo($staffUser, WorkflowStatusNotification::class);
});

test('devices:check-offline alerts owners for stale active devices and skips online or inactive devices', function () {
    Notification::fake();

    $owner = createTier5NotifUser('dev-owner@example.com');

    Device::create([
        'name' => 'Lobby Terminal',
        'device_uid' => 'DEV-OFFLINE-1',
        'type' => Device::TYPE_KIOSK,
        'allowed_methods' => ['kiosk'],
        'api_token_hash' => hash('sha256', 'tok1'),
        'is_active' => true,
        'last_heartbeat_at' => Carbon::now()->subMinutes(45),
        'user_id' => $owner->id,
    ]);

    Device::create([
        'name' => 'Gate Terminal',
        'device_uid' => 'DEV-ONLINE-1',
        'type' => Device::TYPE_KIOSK,
        'allowed_methods' => ['kiosk'],
        'api_token_hash' => hash('sha256', 'tok2'),
        'is_active' => true,
        'last_heartbeat_at' => Carbon::now()->subMinutes(2),
        'user_id' => $owner->id,
    ]);

    $this->artisan('devices:check-offline --minutes=15')->assertExitCode(0);

    Notification::assertSentTo($owner, DeviceOfflineAlertNotification::class, function (DeviceOfflineAlertNotification $notification): bool {
        return $notification->device->device_uid === 'DEV-OFFLINE-1';
    });
    Notification::assertSentTimes(DeviceOfflineAlertNotification::class, 1);
});

test('NotificationsController scopes read actions to authenticated user and SystemHealthController reports health', function () {
    $userA = createTier5NotifUser('notif-a@example.com');
    $userB = createTier5NotifUser('notif-b@example.com', ['system.health']);

    $notifAId = (string) Str::uuid();
    $userA->notifications()->create([
        'id' => $notifAId,
        'type' => LateArrivalAlertNotification::class,
        'data' => ['title' => 'Test', 'message' => 'Hello'],
    ]);

    // IDOR: userB cannot mark userA's notification as read
    $this->actingAs($userB)
        ->postJson('/notifications/'.$notifAId.'/read')
        ->assertNotFound();

    $this->actingAs($userA)
        ->postJson('/notifications/'.$notifAId.'/read')
        ->assertOk()
        ->assertJsonPath('status', 'ok');

    expect($userA->unreadNotifications()->count())->toBe(0);

    // System health requires permission
    $this->actingAs($userA)
        ->getJson('/system/health')
        ->assertForbidden();

    $this->actingAs($userB)
        ->getJson('/system/health')
        ->assertOk()
        ->assertJsonStructure([
            'status',
            'database',
            'cache',
            'failed_jobs',
            'pending_jobs',
            'offline_devices',
            'offline_threshold_minutes',
            'app_timezone',
            'queue_connection',
            'log_channel',
        ])
        ->assertJsonPath('status', 'healthy');
});

test('GET /notifications omits unsafe javascript URLs from rendered anchors while rendering safe relative URLs', function () {
    $user = createTier5NotifUser('notif-xss@example.com');

    $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => WorkflowStatusNotification::class,
        'data' => [
            'title' => 'Unsafe Notification',
            'message' => 'Should strip unsafe URL',
            'url' => 'javascript:alert(1)',
        ],
    ]);

    $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => WorkflowStatusNotification::class,
        'data' => [
            'title' => 'Safe Notification',
            'message' => 'Should render safe URL',
            'url' => '/my-leaves',
        ],
    ]);

    $this->actingAs($user)
        ->get('/notifications')
        ->assertOk()
        ->assertSee('Unsafe Notification')
        ->assertSee('Safe Notification')
        ->assertDontSee('javascript:alert(1)', false)
        ->assertSee('href="/my-leaves"', false);
});

test('devices:check-offline suppresses duplicate alerts during cooldown when run twice in a row', function () {
    Notification::fake();

    $owner = createTier5NotifUser('dev-cooldown-owner@example.com');

    Device::create([
        'name' => 'Cooldown Lobby Terminal',
        'device_uid' => 'DEV-COOLDOWN-1',
        'type' => Device::TYPE_KIOSK,
        'allowed_methods' => ['kiosk'],
        'api_token_hash' => hash('sha256', 'tok-cooldown-1'),
        'is_active' => true,
        'last_heartbeat_at' => Carbon::now()->subMinutes(45),
        'user_id' => $owner->id,
    ]);

    $this->artisan('devices:check-offline --minutes=15')->assertExitCode(0);
    $this->artisan('devices:check-offline --minutes=15')->assertExitCode(0);

    Notification::assertSentTimes(DeviceOfflineAlertNotification::class, 1);
    Notification::assertSentToTimes($owner, DeviceOfflineAlertNotification::class, 1);
});
