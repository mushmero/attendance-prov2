<?php

declare(strict_types=1);

use App\Models\Departments;
use App\Models\Holiday;
use App\Models\Levels;
use App\Models\People;
use App\Models\Shift;
use App\Models\ShiftAssignment;
use App\Models\Units;
use App\Models\User;
use App\Services\ShiftResolverService;
use Carbon\Carbon;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

function createWorkforceUser(string $email, array $permissions): User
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

test('ShiftResolverService follows People > Unit > Department > Default precedence', function () {
    $user = User::create([
        'name' => 'Admin',
        'email' => 'resolver@example.com',
        'password' => bcrypt('StrongP@ssw0rd123!'),
    ]);

    $dept = Departments::create(['name' => 'Ops', 'tag' => 'OPS', 'user_id' => $user->id]);
    $unit = Units::create(['name' => 'Support', 'tag' => 'SUP', 'user_id' => $user->id]);
    $level = Levels::create(['name' => 'Staff', 'tag' => 'STF', 'user_id' => $user->id]);

    $person = People::create([
        'fullname' => 'Ali',
        'level_id' => $level->id,
        'department_id' => $dept->id,
        'unit_id' => $unit->id,
        'user_id' => $user->id,
        'people_no' => 'MY2026OPS0001',
    ]);

    $defaultShift = Shift::create([
        'name' => 'Default Shift',
        'code' => 'DEF',
        'start_time' => '08:00:00',
        'end_time' => '17:00:00',
        'work_days' => [1, 2, 3, 4, 5],
        'is_active' => true,
        'user_id' => $user->id,
    ]);

    $deptShift = Shift::create([
        'name' => 'Dept Shift',
        'code' => 'DEPT',
        'start_time' => '09:00:00',
        'end_time' => '18:00:00',
        'work_days' => [1, 2, 3, 4, 5],
        'is_active' => true,
        'user_id' => $user->id,
    ]);

    $unitShift = Shift::create([
        'name' => 'Unit Shift',
        'code' => 'UNIT',
        'start_time' => '10:00:00',
        'end_time' => '19:00:00',
        'work_days' => [1, 2, 3, 4, 5],
        'is_active' => true,
        'user_id' => $user->id,
    ]);

    $personShift = Shift::create([
        'name' => 'Person Shift',
        'code' => 'PER',
        'start_time' => '11:00:00',
        'end_time' => '20:00:00',
        'work_days' => [1, 2, 3, 4, 5],
        'is_active' => true,
        'user_id' => $user->id,
    ]);

    $resolver = app(ShiftResolverService::class);
    $today = Carbon::create(2026, 6, 15, 9, 0, 0, 'UTC');

    // 1. Default fallback
    expect($resolver->resolveForPerson($person, $today)?->id)->toBe($defaultShift->id);

    // 2. Department overrides default
    ShiftAssignment::create([
        'shift_id' => $deptShift->id,
        'assignable_type' => Departments::class,
        'assignable_id' => $dept->id,
        'effective_from' => '2026-06-01',
        'effective_to' => null,
        'user_id' => $user->id,
    ]);
    expect($resolver->resolveForPerson($person, $today)?->id)->toBe($deptShift->id);

    // 3. Unit overrides Department
    ShiftAssignment::create([
        'shift_id' => $unitShift->id,
        'assignable_type' => Units::class,
        'assignable_id' => $unit->id,
        'effective_from' => '2026-06-01',
        'effective_to' => null,
        'user_id' => $user->id,
    ]);
    expect($resolver->resolveForPerson($person, $today)?->id)->toBe($unitShift->id);

    // 4. People overrides Unit
    ShiftAssignment::create([
        'shift_id' => $personShift->id,
        'assignable_type' => People::class,
        'assignable_id' => $person->id,
        'effective_from' => '2026-06-10',
        'effective_to' => '2026-06-20',
        'user_id' => $user->id,
    ]);
    expect($resolver->resolveForPerson($person, $today)?->id)->toBe($personShift->id);

    // 5. Outside effective_to date falls back to Unit
    expect($resolver->resolveForPerson($person, Carbon::create(2026, 6, 25, 9, 0, 0, 'UTC'))?->id)->toBe($unitShift->id);
});

test('ShiftResolverService checks holidays and workdays accurately', function () {
    $user = User::create([
        'name' => 'Admin',
        'email' => 'holiday@example.com',
        'password' => bcrypt('StrongP@ssw0rd123!'),
    ]);

    $level = Levels::create(['name' => 'Staff', 'tag' => 'STF', 'user_id' => $user->id]);
    $personMY = People::create([
        'fullname' => 'Mei',
        'country' => 'MY',
        'state' => 'Selangor',
        'level_id' => $level->id,
        'user_id' => $user->id,
        'people_no' => 'MY2026STF0010',
    ]);

    Holiday::create([
        'name' => 'New Year',
        'holiday_date' => '2025-01-01',
        'is_recurring' => true,
        'is_paid' => true,
        'user_id' => $user->id,
    ]);

    Holiday::create([
        'name' => 'Selangor Day',
        'holiday_date' => '2026-12-11',
        'country_code' => 'MY',
        'state' => 'Selangor',
        'is_recurring' => false,
        'is_paid' => true,
        'user_id' => $user->id,
    ]);

    $resolver = app(ShiftResolverService::class);
    expect($resolver->isHoliday(Carbon::create(2026, 1, 1), $personMY))->toBeTrue();
    expect($resolver->isHoliday(Carbon::create(2026, 12, 11), $personMY))->toBeTrue();
    expect($resolver->isHoliday(Carbon::create(2026, 12, 12), $personMY))->toBeFalse();

    $shift = new Shift(['work_days' => [1, 2, 3, 4, 5]]);
    expect($resolver->isWorkDay($shift, Carbon::create(2026, 6, 15)))->toBeTrue(); // Monday
    expect($resolver->isWorkDay($shift, Carbon::create(2026, 6, 21)))->toBeFalse(); // Sunday
});

test('shifts, shift_assignments, and holidays CRUD enforce permissions, XSS escaping, and IDOR protection', function () {
    $perms = [
        'shifts', 'shifts.create', 'shifts.store', 'shifts.show', 'shifts.edit', 'shifts.update', 'shifts.delete',
        'shift_assignments', 'shift_assignments.create', 'shift_assignments.store', 'shift_assignments.show', 'shift_assignments.edit', 'shift_assignments.update', 'shift_assignments.delete',
        'holidays', 'holidays.create', 'holidays.store', 'holidays.show', 'holidays.edit', 'holidays.update', 'holidays.delete',
    ];

    $owner = createWorkforceUser('owner@workforce.test', $perms);
    $attacker = createWorkforceUser('attacker@workforce.test', $perms);

    $dept = Departments::create(['name' => 'Engineering', 'tag' => 'ENG', 'user_id' => $owner->id]);

    $this->actingAs($owner);

    // Create Shift
    $this->post('/shifts', [
        'name' => '<script>alert(1)</script>Morning',
        'code' => 'MORN',
        'start_time' => '09:00',
        'end_time' => '18:00',
        'is_overnight' => false,
        'grace_minutes' => 10,
        'early_leave_grace_minutes' => 5,
        'break_minutes' => 60,
        'overtime_threshold_minutes' => 480,
        'work_days' => [1, 2, 3, 4, 5],
        'is_active' => true,
    ])->assertRedirect(route('shifts'));

    $shift = Shift::where('code', 'MORN')->firstOrFail();

    $this->get('/shifts')
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false);

    // Create Shift Assignment
    $this->post('/shift_assignments', [
        'shift_id' => $shift->id,
        'assignable_type' => 'department',
        'assignable_id' => $dept->id,
        'effective_from' => '2026-06-01',
    ])->assertRedirect(route('shift_assignments'));

    $assignment = ShiftAssignment::firstOrFail();
    $this->get('/shift_assignments')->assertOk();

    // Create Holiday
    $this->post('/holidays', [
        'name' => 'National Day',
        'holiday_date' => '2026-08-31',
        'country_code' => 'my',
        'is_recurring' => true,
        'is_paid' => true,
    ])->assertRedirect(route('holidays'));

    $holiday = Holiday::firstOrFail();
    expect($holiday->country_code)->toBe('MY');
    $this->get('/holidays')->assertOk();

    // IDOR check: attacker cannot view, edit, or delete owner's records
    $this->actingAs($attacker);
    $this->get('/shifts/'.$shift->id.'/show')->assertNotFound();
    $this->delete('/shifts/'.$shift->id)->assertNotFound();
    $this->get('/shift_assignments/'.$assignment->id.'/edit')->assertNotFound();
    $this->delete('/holidays/'.$holiday->id)->assertNotFound();
});

test('creating an inactive shift and an unpaid holiday via HTTP POST persists false boolean flags', function () {
    $perms = [
        'shifts', 'shifts.create', 'shifts.store',
        'holidays', 'holidays.create', 'holidays.store',
    ];
    $user = createWorkforceUser('flags@workforce.test', $perms);
    $this->actingAs($user);

    $this->post('/shifts', [
        'name' => 'Inactive Shift',
        'code' => 'INACT1',
        'start_time' => '08:00',
        'end_time' => '17:00',
        'is_overnight' => '0',
        'grace_minutes' => 10,
        'early_leave_grace_minutes' => 5,
        'break_minutes' => 60,
        'overtime_threshold_minutes' => 480,
        'work_days' => [1, 2, 3, 4, 5],
        'is_active' => '0',
    ])->assertRedirect(route('shifts'));

    $shift = Shift::where('code', 'INACT1')->firstOrFail();
    expect($shift->is_active)->toBeFalse();
    expect($shift->is_overnight)->toBeFalse();

    $this->post('/holidays', [
        'name' => 'Unpaid Company Day',
        'holiday_date' => '2026-09-16',
        'country_code' => 'my',
        'is_recurring' => '0',
        'is_paid' => '0',
    ])->assertRedirect(route('holidays'));

    $holiday = Holiday::where('name', 'Unpaid Company Day')->firstOrFail();
    expect($holiday->is_paid)->toBeFalse();
    expect($holiday->is_recurring)->toBeFalse();
});

test('ShiftRequest normalizes code before uniqueness validation so duplicate code returns 302 validation error', function () {
    $user = createWorkforceUser('norm@workforce.test', ['shifts', 'shifts.create', 'shifts.store']);
    $this->actingAs($user);

    $this->post('/shifts', [
        'name' => 'Morning One',
        'code' => 'MORN-01',
        'start_time' => '08:00',
        'end_time' => '17:00',
        'grace_minutes' => 10,
        'early_leave_grace_minutes' => 5,
        'break_minutes' => 60,
        'overtime_threshold_minutes' => 480,
        'work_days' => [1, 2, 3, 4, 5],
        'is_active' => '1',
    ])->assertRedirect(route('shifts'));

    $response = $this->from('/shifts/create')->post('/shifts', [
        'name' => 'Morning One Duplicate',
        'code' => ' morn-01 ',
        'start_time' => '09:00',
        'end_time' => '18:00',
        'grace_minutes' => 10,
        'early_leave_grace_minutes' => 5,
        'break_minutes' => 60,
        'overtime_threshold_minutes' => 480,
        'work_days' => [1, 2, 3, 4, 5],
        'is_active' => '1',
    ]);

    $response->assertRedirect('/shifts/create')
        ->assertSessionHasErrors('code');

    expect(Shift::where('code', 'MORN-01')->count())->toBe(1);
});
