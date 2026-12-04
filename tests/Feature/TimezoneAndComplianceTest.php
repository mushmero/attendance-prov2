<?php

declare(strict_types=1);

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Departments;
use App\Models\Levels;
use App\Models\People;
use App\Models\PeopleCredential;
use App\Models\Shift;
use App\Models\ShiftAssignment;
use App\Models\Units;
use App\Models\User;
use App\Services\AttendanceClockService;
use App\Services\PeopleAnonymizerService;
use App\Services\TimezonePresenter;
use Carbon\Carbon;
use Illuminate\Support\Facades\Notification;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

function createTier5ComplianceUser(string $email, array $permissions = []): User
{
    $user = User::create([
        'name' => 'Compliance User',
        'email' => $email,
        'password' => bcrypt('StrongP@ssw0rd123!'),
    ]);

    $role = Role::firstOrCreate(['name' => 'Tier5CompRole-'.$user->id, 'guard_name' => 'web']);
    foreach ($permissions as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        $role->givePermissionTo($perm);
    }
    $user->assignRole($role);

    return $user;
}

function createTier5OrgBase(User $owner, ?Branch $branch = null, string $peopleNo = 'MY2026T5001'): People
{
    $level = Levels::create(['name' => 'L1-'.$peopleNo, 'tag' => 'L1', 'user_id' => $owner->id]);
    $dept = Departments::create(['name' => 'Dept-'.$peopleNo, 'tag' => 'DT5', 'user_id' => $owner->id]);
    $unit = Units::create(['name' => 'Unit-'.$peopleNo, 'tag' => 'UT5', 'user_id' => $owner->id]);

    return People::create([
        'fullname' => 'Alice Compliance',
        'gender' => 'Female',
        'address' => '10 Privacy Lane',
        'city' => 'Kuala Lumpur',
        'postal_code' => '50450',
        'state' => 'WP',
        'country' => 'Malaysia',
        'level_id' => $level->id,
        'department_id' => $dept->id,
        'unit_id' => $unit->id,
        'branch_id' => $branch?->id,
        'employment_status' => People::STATUS_ACTIVE,
        'user_id' => $owner->id,
        'people_no' => $peopleNo,
    ]);
}

test('TimezonePresenter resolves branch timezone and formats Carbon instances accurately', function () {
    $owner = createTier5ComplianceUser('tz-presenter@example.com');
    $tokyoBranch = Branch::create([
        'name' => 'Tokyo Office',
        'code' => 'TYO',
        'timezone' => 'Asia/Tokyo',
        'is_active' => true,
        'user_id' => $owner->id,
    ]);
    $person = createTier5OrgBase($owner, $tokyoBranch, 'JP2026001');

    $presenter = app(TimezonePresenter::class);

    expect($presenter->resolveTimezone($person))->toBe('Asia/Tokyo')
        ->and($presenter->resolveTimezone(null, null))->toBe((string) config('app.timezone', 'UTC'))
        ->and($presenter->format(Carbon::parse('2026-12-04 00:15:00', 'UTC'), 'Asia/Tokyo'))->toBe('2026-12-04 09:15:00')
        ->and($presenter->format(null, 'Asia/Tokyo'))->toBe('');
});

test('AttendanceClockService evaluates shift windows in branch timezone while storing UTC', function () {
    Notification::fake();

    $owner = createTier5ComplianceUser('tz-clock@example.com');
    $tokyoBranch = Branch::create([
        'name' => 'Tokyo',
        'code' => 'TYO2',
        'timezone' => 'Asia/Tokyo', // UTC+9
        'is_active' => true,
        'user_id' => $owner->id,
    ]);
    $klBranch = Branch::create([
        'name' => 'KL',
        'code' => 'KUL2',
        'timezone' => 'Asia/Kuala_Lumpur', // UTC+8
        'is_active' => true,
        'user_id' => $owner->id,
    ]);

    $tokyoStaff = createTier5OrgBase($owner, $tokyoBranch, 'TYO001');
    $klStaff = createTier5OrgBase($owner, $klBranch, 'KUL001');

    $shift = Shift::create([
        'name' => 'Morning 9-6',
        'code' => 'MORN96',
        'start_time' => '09:00:00',
        'end_time' => '18:00:00',
        'grace_minutes' => 5,
        'early_leave_grace_minutes' => 5,
        'break_minutes' => 60,
        'overtime_threshold_minutes' => 480,
        'is_overnight' => false,
        'work_days' => [1, 2, 3, 4, 5],
        'is_active' => true,
        'user_id' => $owner->id,
    ]);

    foreach ([$tokyoStaff, $klStaff] as $staff) {
        ShiftAssignment::create([
            'shift_id' => $shift->id,
            'assignable_type' => People::class,
            'assignable_id' => $staff->id,
            'effective_from' => '2026-12-01',
            'user_id' => $owner->id,
        ]);
    }

    // 00:15 UTC = 09:15 Asia/Tokyo (Late 15m) and 08:15 Asia/Kuala_Lumpur (Normal 0m)
    $punchUtc = Carbon::parse('2026-12-04 00:15:00', 'UTC');
    $clockService = app(AttendanceClockService::class);

    $tokyoResult = $clockService->punch('TYO001', 'in', 'kiosk', null, $punchUtc);
    $klResult = $clockService->punch('KUL001', 'in', 'kiosk', null, $punchUtc);

    expect($tokyoResult['status'])->toBe('success')
        ->and($tokyoResult['attendance']->status)->toBe('Late')
        ->and($tokyoResult['attendance']->late_minutes)->toBe(15)
        ->and($tokyoResult['attendance']->clock_in->copy()->setTimezone('UTC')->toDateTimeString())->toBe('2026-12-04 00:15:00')
        ->and($klResult['status'])->toBe('success')
        ->and($klResult['attendance']->status)->toBe('Normal')
        ->and($klResult['attendance']->late_minutes)->toBe(0);
});

test('PeopleAnonymizerService anonymizes PII, revokes credentials, and exports personal data', function () {
    $owner = createTier5ComplianceUser('comp-owner@example.com');
    $accountUser = createTier5ComplianceUser('comp-staff@example.com');
    $person = createTier5OrgBase($owner, null, 'PII001');
    $person->update(['account_user_id' => $accountUser->id]);

    $cred = PeopleCredential::create([
        'people_id' => $person->id,
        'credential_type' => PeopleCredential::TYPE_NFC_CARD,
        'credential_uid' => 'NFC-998877',
        'label' => 'Staff Card',
        'is_active' => true,
        'user_id' => $owner->id,
    ]);

    Attendance::create([
        'people_no' => $person->people_no,
        'clock_in' => '2026-12-04 01:00:00',
        'clock_out' => '2026-12-04 10:00:00',
        'status' => 'Normal',
        'worked_minutes' => 480,
    ]);

    $service = app(PeopleAnonymizerService::class);

    $export = $service->exportPersonalData($person);
    expect($export['profile']['fullname'])->toBe('Alice Compliance')
        ->and($export['credentials'])->toHaveCount(1)
        ->and($export['attendances'])->toHaveCount(1);

    $anonymized = $service->anonymize($person, $owner);
    $cred->refresh();

    expect($anonymized->fullname)->toBe('Former Staff #'.$person->id)
        ->and($anonymized->gender)->toBeNull()
        ->and($anonymized->address)->toBeNull()
        ->and($anonymized->city)->toBeNull()
        ->and($anonymized->postal_code)->toBeNull()
        ->and($anonymized->employment_status)->toBe(People::STATUS_RESIGNED)
        ->and($anonymized->account_user_id)->toBeNull()
        ->and($cred->is_active)->toBeFalse()
        ->and($cred->revoked_at)->not->toBeNull()
        ->and(Attendance::where('people_no', 'PII001')->count())->toBe(1)
        ->and(Activity::where('log_name', 'Compliance')->where('subject_id', $person->id)->exists())->toBeTrue();
});

test('ComplianceController enforces policy and IDOR protection for anonymize and export_pii', function () {
    $perms = ['people.anonymize', 'people.export_pii'];
    $owner = createTier5ComplianceUser('ctrl-owner@example.com', $perms);
    $outsider = createTier5ComplianceUser('ctrl-outsider@example.com', $perms);
    $person = createTier5OrgBase($owner, null, 'PII002');

    $this->actingAs($outsider)
        ->get('/people/'.$person->id.'/export-pii')
        ->assertNotFound();

    $this->actingAs($outsider)
        ->post('/people/'.$person->id.'/anonymize')
        ->assertNotFound();

    $this->actingAs($owner)
        ->get('/people/'.$person->id.'/export-pii')
        ->assertOk()
        ->assertJsonPath('profile.people_no', 'PII002');

    $this->actingAs($owner)
        ->post('/people/'.$person->id.'/anonymize')
        ->assertRedirect('/people/'.$person->id.'/show');

    expect($person->fresh()->fullname)->toBe('Former Staff #'.$person->id);
});

test('compliance:prune-records deletes expired activity logs and nulls old attendance metadata', function () {
    config()->set('compliance.activity_log_retention_days', 30);
    config()->set('compliance.device_metadata_retention_days', 30);

    $oldLog = Activity::create([
        'log_name' => 'Test',
        'description' => 'Old event',
    ]);
    Activity::where('id', $oldLog->id)->update(['created_at' => Carbon::now()->subDays(45)]);

    $recentLog = Activity::create([
        'log_name' => 'Test',
        'description' => 'Recent event',
    ]);

    $oldAttendance = Attendance::create([
        'people_no' => 'PRUNE001',
        'clock_in' => Carbon::now()->subDays(45),
        'status' => 'Normal',
        'metadata' => ['raw' => 'device-payload'],
    ]);
    Attendance::where('id', $oldAttendance->id)->update(['created_at' => Carbon::now()->subDays(45)]);

    $recentAttendance = Attendance::create([
        'people_no' => 'PRUNE002',
        'clock_in' => Carbon::now(),
        'status' => 'Normal',
        'metadata' => ['raw' => 'keep-me'],
    ]);

    $this->artisan('compliance:prune-records')->assertExitCode(0);

    expect(Activity::find($oldLog->id))->toBeNull()
        ->and(Activity::find($recentLog->id))->not->toBeNull()
        ->and($oldAttendance->fresh()->metadata)->toBeNull()
        ->and($recentAttendance->fresh()->metadata)->toBe(['raw' => 'keep-me']);
});

test('PeopleAnonymizerService::anonymize revokes Sanctum tokens and clears prior People PII entries from activity_log', function () {
    $owner = createTier5ComplianceUser('comp-revoke-owner@example.com');
    $accountUser = createTier5ComplianceUser('comp-revoke-staff@example.com');
    $person = createTier5OrgBase($owner, null, 'PII003');
    $person->update(['account_user_id' => $accountUser->id]);

    $accountUser->createToken('mobile-device');
    expect($accountUser->tokens()->count())->toBe(1);

    $priorLog = activity('People')
        ->causedBy($owner)
        ->performedOn($person)
        ->withProperties(['attributes' => ['fullname' => 'Alice Compliance', 'address' => '10 Privacy Lane']])
        ->log('updated');

    expect(Activity::find($priorLog->id))->not->toBeNull();

    app(PeopleAnonymizerService::class)->anonymize($person, $owner);

    expect($accountUser->tokens()->count())->toBe(0)
        ->and(Activity::find($priorLog->id))->toBeNull()
        ->and(Activity::where('subject_type', People::class)->where('subject_id', $person->id)->where('log_name', 'Compliance')->count())->toBe(1);
});
