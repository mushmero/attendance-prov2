<?php

declare(strict_types=1);

use App\Helpers\Helper;
use App\Models\AppSetting;
use App\Models\Branch;
use App\Models\Departments;
use App\Models\LeaveType;
use App\Models\Levels;
use App\Models\Shift;
use App\Models\Units;
use App\Models\User;
use App\Services\SetupService;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

function createSuperadminUser(): User
{
    $user = User::create([
        'name' => 'Setup Superadmin',
        'email' => 'setup-superadmin@example.com',
        'password' => bcrypt('StrongP@ssw0rd123!'),
    ]);

    $role = Role::firstOrCreate(['name' => 'Superadmin', 'guard_name' => 'web']);
    $user->assignRole($role);

    return $user;
}

function createRegularStaffUser(): User
{
    $user = User::create([
        'name' => 'Regular Staff',
        'email' => 'regular-staff@example.com',
        'password' => bcrypt('StrongP@ssw0rd123!'),
    ]);

    $role = Role::firstOrCreate(['name' => 'Staff', 'guard_name' => 'web']);
    Permission::findOrCreate('home', 'web');
    $role->givePermissionTo('home');
    $user->assignRole($role);

    return $user;
}

function validSetupPayload(array $overrides = []): array
{
    return array_merge([
        'company_name' => 'Acme Attendance Corp',
        'branch_code' => 'hq-01',
        'branch_name' => 'Headquarters',
        'branch_timezone' => 'Asia/Kuala_Lumpur',
        'branch_address' => '100 Main Street',
        'department_name' => 'Engineering',
        'department_tag' => 'eng',
        'unit_name' => 'Platform',
        'unit_tag' => 'plt',
        'level_name' => 'Senior',
        'level_tag' => 'snr',
        'shift_code' => 'day-01',
        'shift_name' => 'Standard Day',
        'start_time' => '09:00',
        'end_time' => '18:00',
        'grace_minutes' => 15,
        'break_minutes' => 60,
        'overtime_threshold_minutes' => 480,
        'work_days' => [1, 2, 3, 4, 5],
        'annual_leave_days' => 14,
        'medical_leave_days' => 14,
        'clock_in_time_limit' => '09:30:00',
    ], $overrides);
}

test('non-superadmin is blocked from setup routes with 403 and sees 503 pending view on /home when setup is incomplete', function () {
    config(['attendance.enforce_setup_in_tests' => true]);

    $staff = createRegularStaffUser();

    $this->actingAs($staff)
        ->get(route('setup.index'))
        ->assertForbidden();

    $this->actingAs($staff)
        ->post(route('setup.store'), validSetupPayload())
        ->assertForbidden();

    $this->actingAs($staff)
        ->get(route('home'))
        ->assertStatus(503)
        ->assertViewIs('setup.pending');
});

test('superadmin is redirected from /home and system routes to /setup when incomplete while login and kiosk remain accessible', function () {
    config(['attendance.enforce_setup_in_tests' => true]);

    $superadmin = createSuperadminUser();

    $this->get(route('login'))->assertOk();
    $this->get(route('welcome'))->assertOk();

    $this->actingAs($superadmin)
        ->get(route('home'))
        ->assertRedirect(route('setup.index'));

    $this->actingAs($superadmin)
        ->get(route('users'))
        ->assertRedirect(route('setup.index'));

    $this->actingAs($superadmin)
        ->get(route('setup.index'))
        ->assertOk()
        ->assertViewIs('setup.index')
        ->assertViewHasAll(['timezones', 'defaults']);
});

test('completing POST /setup creates initial org, shift, leave types, settings, syncs permissions, and permanently locks /setup', function () {
    config(['attendance.enforce_setup_in_tests' => true]);

    $superadmin = createSuperadminUser();

    $this->actingAs($superadmin)
        ->post(route('setup.store'), validSetupPayload())
        ->assertRedirect(route('home'));

    $branch = Branch::where('code', 'HQ-01')->first();
    expect($branch)->not->toBeNull();
    expect($branch->name)->toBe('Headquarters');
    expect($branch->timezone)->toBe('Asia/Kuala_Lumpur');
    expect($branch->is_active)->toBeTrue();

    $department = Departments::where('tag', 'ENG')->first();
    expect($department)->not->toBeNull();
    expect($department->name)->toBe('Engineering');

    $unit = Units::where('tag', 'PLT')->first();
    expect($unit)->not->toBeNull();
    expect($unit->name)->toBe('Platform');

    $level = Levels::where('tag', 'SNR')->first();
    expect($level)->not->toBeNull();
    expect($level->name)->toBe('Senior');

    $shift = Shift::where('code', 'DAY-01')->first();
    expect($shift)->not->toBeNull();
    expect($shift->name)->toBe('Standard Day');
    expect($shift->start_time)->toBe('09:00:00');
    expect($shift->end_time)->toBe('18:00:00');
    expect($shift->work_days)->toBe([1, 2, 3, 4, 5]);
    expect($shift->is_active)->toBeTrue();

    $al = LeaveType::where('code', 'AL')->first();
    $mc = LeaveType::where('code', 'MC')->first();
    expect($al)->not->toBeNull();
    expect((float) $al->default_days_per_year)->toBe(14.0);
    expect($mc)->not->toBeNull();
    expect((float) $mc->default_days_per_year)->toBe(14.0);

    expect(AppSetting::where('parameter', 'clock_in_time_limit')->value('value'))->toBe('09:30:00');
    expect(AppSetting::where('parameter', 'company_name')->value('value'))->toBe('Acme Attendance Corp');
    expect(AppSetting::where('parameter', 'setup_completed_at')->value('value'))->not->toBeEmpty();

    $superadmin->refresh();
    expect($superadmin->can('home'))->toBeTrue();
    expect($superadmin->can('branches'))->toBeTrue();

    // One-time lock: /setup is permanently 404 after completion
    $this->actingAs($superadmin)
        ->get(route('setup.index'))
        ->assertNotFound();

    $this->actingAs($superadmin)
        ->post(route('setup.store'), validSetupPayload(['branch_code' => 'HQ-02', 'shift_code' => 'DAY-02']))
        ->assertNotFound();

    // /home is now accessible
    $this->actingAs($superadmin)
        ->get(route('home'))
        ->assertOk();
});

test('SetupService::complete throws DomainException if called after setup is already completed', function () {
    $superadmin = createSuperadminUser();
    $service = app(SetupService::class);

    $service->complete(validSetupPayload(), $superadmin);

    expect(fn () => $service->complete(validSetupPayload([
        'branch_code' => 'HQ-02',
        'shift_code' => 'DAY-02',
    ]), $superadmin))->toThrow(DomainException::class);
});

test('POST /setup validates timezone, work_days, and required fields', function () {
    config(['attendance.enforce_setup_in_tests' => true]);

    $superadmin = createSuperadminUser();

    $this->actingAs($superadmin)
        ->post(route('setup.store'), validSetupPayload([
            'branch_timezone' => 'Invalid/Timezone',
            'work_days' => [],
        ]))
        ->assertSessionHasErrors(['branch_timezone', 'work_days']);
});

test('guest access to GET /setup and POST /setup redirects to /login', function () {
    config(['attendance.enforce_setup_in_tests' => true]);

    $this->get(route('setup.index'))
        ->assertRedirect(route('login'));

    $this->post(route('setup.store'), validSetupPayload())
        ->assertRedirect(route('login'));
});

test('JSON requests to /home when setup is incomplete return 409 for Superadmin and 503 for non-Superadmin', function () {
    config(['attendance.enforce_setup_in_tests' => true]);

    $superadmin = createSuperadminUser();
    $staff = createRegularStaffUser();

    $this->actingAs($superadmin)
        ->getJson(route('home'))
        ->assertStatus(409);

    $this->actingAs($staff)
        ->getJson(route('home'))
        ->assertStatus(503);
});

test('POST /setup with optional fields omitted and pre-existing org tags succeeds and defaults clock_in_time_limit to 09:00:00', function () {
    config(['attendance.enforce_setup_in_tests' => true]);

    $superadmin = createSuperadminUser();

    Departments::create([
        'name' => 'Existing Engineering',
        'tag' => 'ENG',
        'user_id' => $superadmin->id,
    ]);
    Units::create([
        'name' => 'Existing Platform',
        'tag' => 'PLT',
        'user_id' => $superadmin->id,
    ]);
    Levels::create([
        'name' => 'Existing Senior',
        'tag' => 'SNR',
        'user_id' => $superadmin->id,
    ]);

    $payload = validSetupPayload();
    unset(
        $payload['company_name'],
        $payload['branch_address'],
        $payload['annual_leave_days'],
        $payload['medical_leave_days'],
        $payload['clock_in_time_limit'],
    );

    $this->actingAs($superadmin)
        ->post(route('setup.store'), $payload)
        ->assertRedirect(route('home'));

    expect(Departments::where('tag', 'ENG')->count())->toBe(1);
    expect(Departments::where('tag', 'ENG')->value('name'))->toBe('Existing Engineering');
    expect(Units::where('tag', 'PLT')->count())->toBe(1);
    expect(Units::where('tag', 'PLT')->value('name'))->toBe('Existing Platform');
    expect(Levels::where('tag', 'SNR')->count())->toBe(1);
    expect(Levels::where('tag', 'SNR')->value('name'))->toBe('Existing Senior');

    expect(AppSetting::where('parameter', 'clock_in_time_limit')->value('value'))->toBe('09:00:00');
    expect(AppSetting::where('parameter', 'company_name')->exists())->toBeFalse();
    expect(LeaveType::where('code', 'AL')->exists())->toBeFalse();
    expect(LeaveType::where('code', 'MC')->exists())->toBeFalse();
    expect(Branch::where('code', 'HQ-01')->value('address'))->toBeNull();
    expect(AppSetting::where('parameter', 'setup_completed_at')->value('value'))->not->toBeEmpty();
});

test('POST /setup with invalid payload after setup is already completed returns 404', function () {
    config(['attendance.enforce_setup_in_tests' => true]);

    $superadmin = createSuperadminUser();
    app(SetupService::class)->complete(validSetupPayload(), $superadmin);

    $this->actingAs($superadmin)
        ->post(route('setup.store'), [
            'branch_timezone' => 'Invalid/Timezone',
            'work_days' => [],
        ])
        ->assertNotFound();
});

test('configured company_name setting overrides default app title across kiosk, login, and dashboard', function () {
    $superadmin = createSuperadminUser();
    Permission::findOrCreate('home', 'web');
    Role::findByName('Superadmin', 'web')->givePermissionTo('home');

    $this->get('/')->assertOk()->assertSee('Attendance Pro');

    AppSetting::create([
        'parameter' => 'company_name',
        'value' => 'Acme Holdings Sdn Bhd',
        'user_id' => $superadmin->id,
    ]);

    expect(Helper::companyName())->toBe('Acme Holdings Sdn Bhd');

    $this->get('/')->assertOk()->assertSee('Acme Holdings Sdn Bhd');
    $this->get('/login')->assertOk()->assertSee('Acme Holdings Sdn Bhd');
    $this->actingAs($superadmin)->get('/home')->assertOk()->assertSee('Acme Holdings Sdn Bhd');

    $setting = AppSetting::where('parameter', 'company_name')->firstOrFail();
    $setting->update(['value' => 'Beta Corp']);

    expect(Helper::companyName())->toBe('Beta Corp');
});
