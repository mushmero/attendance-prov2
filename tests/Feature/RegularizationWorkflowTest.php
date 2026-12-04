<?php

declare(strict_types=1);

use App\Models\Attendance;
use App\Models\AttendanceRegularization;
use App\Models\Departments;
use App\Models\Levels;
use App\Models\People;
use App\Models\Shift;
use App\Models\ShiftAssignment;
use App\Models\Units;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

function createRegUser(string $email, array $permissions): User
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

test('approving regularization updates attendance and recalculates shift time metrics', function () {
    $owner = createRegUser('reg-owner@example.com', [
        'regularizations.store',
        'regularizations.approve',
        'regularizations.reject',
        'regularizations.attachment',
    ]);

    $dept = Departments::create(['name' => 'Eng', 'tag' => 'ENG', 'user_id' => $owner->id]);
    $unit = Units::create(['name' => 'Backend', 'tag' => 'BE', 'user_id' => $owner->id]);
    $level = Levels::create(['name' => 'Senior', 'tag' => 'SNR', 'user_id' => $owner->id]);

    $person = People::create([
        'fullname' => 'Budi Santoso',
        'level_id' => $level->id,
        'department_id' => $dept->id,
        'unit_id' => $unit->id,
        'user_id' => $owner->id,
        'people_no' => 'MY2026ENG0001',
    ]);

    $shift = Shift::create([
        'name' => 'Day Shift',
        'code' => 'DAY-REG',
        'start_time' => '09:00:00',
        'end_time' => '18:00:00',
        'is_overnight' => false,
        'grace_minutes' => 10,
        'early_leave_grace_minutes' => 5,
        'break_minutes' => 60,
        'overtime_threshold_minutes' => 480,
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

    // Existing Incomplete attendance row on 2026-12-07 (Monday)
    $attendance = Attendance::create([
        'people_no' => $person->people_no,
        'shift_id' => $shift->id,
        'scheduled_in' => Carbon::parse('2026-12-07 09:00:00'),
        'scheduled_out' => Carbon::parse('2026-12-07 18:00:00'),
        'clock_in' => Carbon::parse('2026-12-07 09:30:00'),
        'clock_out' => null,
        'status' => 'Incomplete',
    ]);

    $this->actingAs($owner)
        ->post('/regularizations', [
            'people_id' => $person->id,
            'attendance_id' => $attendance->id,
            'target_date' => '2026-12-07',
            'requested_clock_in' => '2026-12-07 09:20:00',
            'requested_clock_out' => '2026-12-07 19:00:00',
            'reason' => 'Forgot to clock out at kiosk',
        ])
        ->assertRedirect('/regularizations');

    $reg = AttendanceRegularization::firstOrFail();
    expect($reg->status)->toBe('pending');

    $this->actingAs($owner)
        ->post("/regularizations/{$reg->id}/approve", ['review_notes' => 'Verified with CCTV'])
        ->assertRedirect("/regularizations/{$reg->id}/show");

    $reg->refresh();
    $attendance->refresh();

    expect($reg->status)->toBe('approved');
    expect($reg->reviewed_by)->toBe($owner->id);
    expect($attendance->status)->toBe('Late');
    expect($attendance->late_minutes)->toBe(20);
    expect($attendance->early_leave_minutes)->toBe(0);
    // Gross 09:20 -> 19:00 = 580 mins - 60 break = 520 worked; OT = 520 - 480 = 40
    expect($attendance->worked_minutes)->toBe(520);
    expect($attendance->overtime_minutes)->toBe(40);
});

test('regularization attachment download and approve enforce permissions and IDOR', function () {
    Storage::fake('local');

    $owner = createRegUser('reg-sec-owner@example.com', [
        'regularizations.store',
        'regularizations.attachment',
    ]);
    $noPermUser = createRegUser('reg-sec-noperm@example.com', ['home']);
    $otherUser = createRegUser('reg-sec-other@example.com', ['regularizations.attachment']);

    $dept = Departments::create(['name' => 'Ops', 'tag' => 'OPS', 'user_id' => $owner->id]);
    $unit = Units::create(['name' => 'NOC', 'tag' => 'NOC', 'user_id' => $owner->id]);
    $level = Levels::create(['name' => 'Tech', 'tag' => 'TCH', 'user_id' => $owner->id]);

    $person = People::create([
        'fullname' => 'Siti Nurhaliza',
        'level_id' => $level->id,
        'department_id' => $dept->id,
        'unit_id' => $unit->id,
        'user_id' => $owner->id,
        'people_no' => 'MY2026OPS0002',
    ]);

    $file = UploadedFile::fake()->image('proof.png');

    $this->actingAs($owner)
        ->post('/regularizations', [
            'people_id' => $person->id,
            'target_date' => '2026-12-08',
            'requested_clock_in' => '2026-12-08 09:00:00',
            'requested_clock_out' => '2026-12-08 18:00:00',
            'reason' => 'Kiosk offline',
            'attachment' => $file,
        ])
        ->assertRedirect('/regularizations');

    $reg = AttendanceRegularization::firstOrFail();
    Storage::disk('local')->assertExists($reg->attachment_path);

    $this->actingAs($noPermUser)
        ->get("/regularizations/{$reg->id}/attachment")
        ->assertStatus(403);

    $this->actingAs($otherUser)
        ->get("/regularizations/{$reg->id}/attachment")
        ->assertStatus(404);

    $this->actingAs($noPermUser)
        ->post("/regularizations/{$reg->id}/approve")
        ->assertStatus(403);

    $this->actingAs($owner)
        ->get("/regularizations/{$reg->id}/attachment")
        ->assertOk();
});
