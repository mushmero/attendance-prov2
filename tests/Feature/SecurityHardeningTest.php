<?php

declare(strict_types=1);

use App\Models\ActivityLog;
use App\Models\AppSetting;
use App\Models\Departments;
use App\Models\Levels;
use App\Models\People;
use App\Models\Units;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

function createAuthorizedUser(string $email = 'user@example.com', array $permissions = []): User
{
    $user = User::create([
        'name' => 'Test User',
        'email' => $email,
        'password' => bcrypt('StrongP@ssw0rd123!'),
    ]);

    $role = Role::firstOrCreate(['name' => 'Manager-'.$user->id, 'guard_name' => 'web']);
    foreach ($permissions as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        $role->givePermissionTo($perm);
    }
    $user->assignRole($role);

    return $user;
}

test('public registration route is disabled', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register', [
        'name' => 'Attacker',
        'email' => 'attacker@example.com',
        'password' => 'StrongP@ssw0rd123!',
        'password_confirmation' => 'StrongP@ssw0rd123!',
    ])->assertNotFound();
});

test('security headers are present on responses', function () {
    $response = $this->get('/');

    $response->assertOk()
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

    expect($response->headers->get('Content-Security-Policy'))->toContain("frame-ancestors 'self'");
});

test('user activity log never records password hashes', function () {
    $user = User::create([
        'name' => 'Alice',
        'email' => 'alice@example.com',
        'password' => bcrypt('SuperSecretP@ss123!'),
    ]);

    $user->update(['name' => 'Alice Updated', 'password' => bcrypt('AnotherSecretP@ss123!')]);

    $logs = ActivityLog::where('subject_type', User::class)
        ->where('subject_id', $user->id)
        ->get();

    expect($logs)->not->toBeEmpty();
    foreach ($logs as $log) {
        $props = json_encode($log->properties->toArray());
        expect($props)->not->toContain('password');
    }
});

test('IDOR protection blocks accessing or modifying another users records', function () {
    $perms = [
        'people.show', 'people.edit', 'people.update', 'people.delete',
        'department.show', 'department.edit', 'department.update', 'department.delete',
        'units.show', 'units.edit', 'units.update', 'units.delete',
        'levels.show', 'levels.edit', 'levels.update', 'levels.delete',
        'app_setting.show', 'app_setting.edit', 'app_setting.update', 'app_setting.delete',
    ];

    $owner = createAuthorizedUser('owner@example.com', $perms);
    $attacker = createAuthorizedUser('attacker@example.com', $perms);

    $level = Levels::create(['name' => 'L1', 'tag' => 'L1', 'user_id' => $owner->id]);
    $dept = Departments::create(['name' => 'IT', 'tag' => 'IT', 'user_id' => $owner->id]);
    $unit = Units::create(['name' => 'Dev', 'tag' => 'DEV', 'user_id' => $owner->id]);
    $setting = AppSetting::create(['parameter' => 'k1', 'value' => 'v1', 'user_id' => $owner->id]);
    $person = People::create([
        'fullname' => 'Owner Staff',
        'level_id' => $level->id,
        'department_id' => $dept->id,
        'unit_id' => $unit->id,
        'user_id' => $owner->id,
        'people_no' => 'MY2026IT-DEV0001',
    ]);

    $this->actingAs($attacker);

    $this->get("/people/{$person->id}/show")->assertNotFound();
    $this->get("/people/{$person->id}/edit")->assertNotFound();
    $this->put("/people/{$person->id}", ['fullname' => 'Hacked', 'level' => $level->id])->assertNotFound();
    $this->delete("/people/{$person->id}")->assertNotFound();

    $this->get("/department/{$dept->id}/show")->assertNotFound();
    $this->delete("/department/{$dept->id}")->assertNotFound();

    $this->get("/units/{$unit->id}/show")->assertNotFound();
    $this->delete("/units/{$unit->id}")->assertNotFound();

    $this->get("/levels/{$level->id}/show")->assertNotFound();
    $this->delete("/levels/{$level->id}")->assertNotFound();

    $this->get("/app_setting/{$setting->id}/show")->assertNotFound();
    $this->delete("/app_setting/{$setting->id}")->assertNotFound();
});

test('GET delete routes are no longer accepted', function () {
    $user = createAuthorizedUser('deltest@example.com', ['department.delete']);
    $dept = Departments::create(['name' => 'HR', 'tag' => 'HR', 'user_id' => $user->id]);

    $this->actingAs($user)
        ->get("/department/{$dept->id}/delete")
        ->assertNotFound();
});

test('login page renders successfully without RouteServiceProvider', function () {
    $this->get('/login')->assertOk();
});

test('superadmin user and role cannot be deleted', function () {
    $superadminRole = Role::firstOrCreate(['name' => 'Superadmin', 'guard_name' => 'web']);
    $superadminUser = User::create([
        'name' => 'Super Admin',
        'email' => 'superadmin@example.com',
        'password' => bcrypt('StrongP@ssw0rd123!'),
    ]);
    $superadminUser->assignRole($superadminRole);

    $admin = createAuthorizedUser('admin-guard@example.com', ['users.delete', 'roles.delete']);

    $this->actingAs($admin)
        ->delete(route('users.delete', $superadminUser->id))
        ->assertForbidden();

    $this->actingAs($admin)
        ->delete(route('roles.delete', $superadminRole->id))
        ->assertForbidden();
});

test('on-prem HTTP mode does not emit HSTS when FORCE_HTTPS is false', function () {
    config()->set('app.force_https', false);

    $response = $this->get('/');

    $response->assertOk();
    expect($response->headers->has('Strict-Transport-Security'))->toBeFalse();
});
