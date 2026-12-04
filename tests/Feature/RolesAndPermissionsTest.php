<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

test('roles store and update auto-create missing route permissions and allow omitting systemPermissions', function () {
    $admin = User::create([
        'name' => 'Role Admin',
        'email' => 'role-admin@example.com',
        'password' => bcrypt('StrongP@ssw0rd123!'),
    ]);

    $adminRole = Role::firstOrCreate(['name' => 'Superadmin', 'guard_name' => 'web']);
    foreach (['roles', 'roles.create', 'roles.store', 'roles.edit', 'roles.update'] as $perm) {
        Permission::findOrCreate($perm, 'web');
        $adminRole->givePermissionTo($perm);
    }
    $admin->assignRole($adminRole);

    // Ensure 'shifts' and 'shifts.create' do not exist yet in DB
    expect(Permission::where('name', 'shifts')->exists())->toBeFalse();

    $this->actingAs($admin)
        ->post(route('roles.store'), [
            'name' => 'Shift Manager',
            'permissions' => ['shifts.shifts', 'shifts.create'],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $createdRole = Role::findByName('Shift Manager', 'web');
    expect($createdRole->hasPermissionTo('shifts'))->toBeTrue();
    expect($createdRole->hasPermissionTo('shifts.create'))->toBeTrue();

    // Update role with another unseeded permission and no systemPermissions
    $this->actingAs($admin)
        ->put(route('roles.update', $createdRole->id), [
            'name' => 'Shift Manager Updated',
            'permissions' => ['holidays.holidays', 'holidays.create'],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $createdRole->refresh();
    expect($createdRole->name)->toBe('Shift Manager Updated');
    expect($createdRole->hasPermissionTo('holidays'))->toBeTrue();
    expect($createdRole->hasPermissionTo('shifts'))->toBeFalse();
});

test('permissions:generate and permissions:syncadmin seed all route permissions and sync to Superadmin', function () {
    $superadmin = Role::firstOrCreate(['name' => 'Superadmin', 'guard_name' => 'web']);

    Artisan::call('permissions:generate');
    Artisan::call('permissions:syncadmin');

    $superadmin->refresh();

    expect(Permission::where('name', 'shifts')->exists())->toBeTrue();
    expect(Permission::where('name', 'leave_requests.approve')->exists())->toBeTrue();
    expect(Permission::where('name', 'devices.rotate_token')->exists())->toBeTrue();
    expect(Permission::where('name', 'payroll_summary')->exists())->toBeTrue();
    expect(Permission::where('name', 'system.health')->exists())->toBeTrue();
    expect($superadmin->hasPermissionTo('shifts'))->toBeTrue();
    expect($superadmin->hasPermissionTo('system.health'))->toBeTrue();
});
