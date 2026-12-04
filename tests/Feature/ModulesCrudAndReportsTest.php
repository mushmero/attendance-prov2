<?php

declare(strict_types=1);

use App\Models\AppSetting;
use App\Models\Attendance;
use App\Models\Departments;
use App\Models\Levels;
use App\Models\People;
use App\Models\Units;
use App\Models\User;
use Carbon\Carbon;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

function actingAdmin(): User
{
    $user = User::create([
        'name' => 'Super Admin',
        'email' => 'superadmin@example.com',
        'password' => bcrypt('StrongP@ssw0rd123!'),
    ]);

    $perms = [
        'home',
        'people', 'people.create', 'people.store', 'people.show', 'people.edit', 'people.update', 'people.delete',
        'department', 'department.create', 'department.store', 'department.show', 'department.edit', 'department.update', 'department.delete',
        'units', 'units.create', 'units.store', 'units.show', 'units.edit', 'units.update', 'units.delete',
        'levels', 'levels.create', 'levels.store', 'levels.show', 'levels.edit', 'levels.update', 'levels.delete',
        'app_setting', 'app_setting.create', 'app_setting.store', 'app_setting.show', 'app_setting.edit', 'app_setting.update', 'app_setting.delete',
        'reports', 'reports.export',
        'users', 'users.store',
    ];

    $role = Role::firstOrCreate(['name' => 'Superadmin', 'guard_name' => 'web']);
    foreach ($perms as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        $role->givePermissionTo($perm);
    }
    $user->assignRole($role);

    return $user;
}

test('departments, units, levels CRUD and bug fixes work', function () {
    $user = actingAdmin();
    $this->actingAs($user);

    // Create & list department -> edit link uses singular /department/{id}/edit
    $this->post('/department', ['name' => 'Engineering', 'tag' => 'ENG'])->assertRedirect();
    $dept = Departments::where('tag', 'ENG')->firstOrFail();

    $this->get('/department')
        ->assertOk()
        ->assertSee('\/department\/'.$dept->id.'\/edit');

    // Levels index shows 'Levels' title (not 'Departments')
    $this->post('/levels', ['name' => 'Senior', 'tag' => 'SNR'])->assertRedirect();
    $this->get('/levels')
        ->assertOk()
        ->assertSee('Levels List');

    // Units CRUD
    $this->post('/units', ['name' => 'Backend', 'tag' => 'BE'])->assertRedirect();
    $unit = Units::where('tag', 'BE')->firstOrFail();
    $this->delete('/units/'.$unit->id)->assertRedirect(route('units'));
});

test('people store, XSS escaping, and destroy redirect to people route', function () {
    $user = actingAdmin();
    $this->actingAs($user);

    $level = Levels::create(['name' => 'Junior', 'tag' => 'JNR', 'user_id' => $user->id]);

    $this->post('/people', [
        'fullname' => '<script>alert(1)</script>',
        'gender' => 'Male',
        'level' => $level->id,
    ])->assertRedirect();

    $person = People::firstOrFail();

    $this->get('/people')
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false);

    $this->delete('/people/'.$person->id)
        ->assertRedirect(route('people'));
});

test('app setting update ignores its own id for unique parameter validation', function () {
    $user = actingAdmin();
    $this->actingAs($user);

    $setting = AppSetting::create([
        'parameter' => 'clock_in_time_limit',
        'value' => '09:00:00',
        'user_id' => $user->id,
    ]);

    $this->put('/app_setting/'.$setting->id, [
        'parameter' => 'clock_in_time_limit',
        'value' => '10:00:00',
    ])->assertRedirect();

    expect($setting->fresh()->value)->toBe('10:00:00');
});

test('users store enforces strong password policy', function () {
    $user = actingAdmin();
    $this->actingAs($user);

    $this->post('/settings_users', [
        'name' => 'Weak User',
        'email' => 'weak@example.com',
        'password' => '123456',
        'password_confirmation' => '123456',
        'roles' => ['Superadmin'],
    ])->assertSessionHasErrors('password');
});

test('reports and home dashboard validate dates and return aggregated data', function () {
    $user = actingAdmin();
    $this->actingAs($user);

    Attendance::create([
        'people_no' => 'MY2026ENG0001',
        'clock_in' => Carbon::now()->toDateTimeString(),
        'status' => 'Normal',
    ]);

    $this->get('/reports?filter=Custom&fromDate=invalid-date')
        ->assertSessionHasErrors('fromDate');

    $this->get('/reports?filter=Today')
        ->assertOk()
        ->assertSee('MY2026ENG0001');

    $this->post('/home/data', ['option' => 'Today'])
        ->assertOk()
        ->assertJsonPath('result.normal', 1)
        ->assertJsonPath('result.late', 0);

    $this->post('/home/chartdata', ['filter' => 'Daily'])
        ->assertOk()
        ->assertJsonPath('status', true);
});
