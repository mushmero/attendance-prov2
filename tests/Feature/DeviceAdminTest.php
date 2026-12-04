<?php

declare(strict_types=1);

use App\Models\Departments;
use App\Models\Device;
use App\Models\Levels;
use App\Models\People;
use App\Models\PeopleCredential;
use App\Models\Units;
use App\Models\User;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

function createAdminWithPermissions(string $email, array $permissions): User
{
    $user = User::create([
        'name' => 'Admin '.$email,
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

test('devices store, rotateToken, and activity log never expose plaintext token or hmac secret', function () {
    $admin = createAdminWithPermissions('dev-crud@example.com', [
        'devices', 'devices.store', 'devices.update', 'devices.rotate_token', 'devices.delete',
    ]);

    $response = $this->actingAs($admin)->post('/devices', [
        'name' => 'Front Gate Face',
        'device_uid' => 'gate-face-01',
        'type' => Device::TYPE_FACE,
        'location' => 'Gate A',
        'allowed_methods' => ['face', 'nfc_card'],
        'is_active' => '1',
        'enable_hmac' => '1',
        'ip_whitelist' => "192.168.1.10\n10.0.0.0/24",
    ]);

    $device = Device::where('device_uid', 'GATE-FACE-01')->first();
    expect($device)->not->toBeNull();
    $response->assertRedirect(route('devices.show', $device->id));

    $flashedToken = session('flash_device_token');
    expect($flashedToken)->toBeString()->toHaveLength(48)
        ->and($device->api_token_hash)->toBe(hash('sha256', $flashedToken))
        ->and($device->hmac_secret)->toBeString()->not->toBeEmpty()
        ->and($device->ip_whitelist)->toBe(['192.168.1.10', '10.0.0.0/24']);

    // Activity log must not contain api_token_hash or hmac_secret
    $activityJson = Activity::where('log_name', 'Device')->latest('id')->first()?->properties?->toJson() ?? '';
    expect($activityJson)->not->toContain('api_token_hash')
        ->and($activityJson)->not->toContain('hmac_secret')
        ->and($activityJson)->not->toContain($flashedToken);

    // Rotate token
    $oldHash = $device->api_token_hash;
    $this->actingAs($admin)
        ->post('/devices/'.$device->id.'/rotate-token')
        ->assertRedirect(route('devices.show', $device->id));

    $newToken = session('flash_device_token');
    expect($newToken)->toBeString()->toHaveLength(48)
        ->and($device->fresh()->api_token_hash)->not->toBe($oldHash)
        ->and($device->fresh()->api_token_hash)->toBe(hash('sha256', $newToken));

    // IDOR: another user cannot rotate or delete
    $other = createAdminWithPermissions('other-dev@example.com', [
        'devices.rotate_token', 'devices.delete',
    ]);

    $this->actingAs($other)->post('/devices/'.$device->id.'/rotate-token')->assertNotFound();
    $this->actingAs($other)->delete('/devices/'.$device->id)->assertNotFound();

    // Owner can delete
    $this->actingAs($admin)->delete('/devices/'.$device->id)->assertRedirect(route('devices'));
    expect(Device::find($device->id))->toBeNull();
});

test('people credentials store, revoke, destroy enforce ownership and PeopleController::show passes credentials', function () {
    $admin = createAdminWithPermissions('cred-admin@example.com', [
        'people_credentials', 'people_credentials.store', 'people_credentials.revoke', 'people_credentials.delete', 'people.show',
    ]);
    $other = createAdminWithPermissions('cred-other@example.com', [
        'people_credentials.store', 'people_credentials.revoke', 'people_credentials.delete',
    ]);

    $dept = Departments::create(['name' => 'HR', 'tag' => 'HR', 'user_id' => $admin->id]);
    $unit = Units::create(['name' => 'Ops', 'tag' => 'OPS', 'user_id' => $admin->id]);
    $level = Levels::create(['name' => 'L1', 'tag' => 'L1', 'user_id' => $admin->id]);

    $person = People::create([
        'fullname' => 'Staff Credentialed',
        'level_id' => $level->id,
        'department_id' => $dept->id,
        'unit_id' => $unit->id,
        'user_id' => $admin->id,
        'people_no' => 'MY2026HR0001',
    ]);

    // Other user cannot bind credential to admin's staff
    $this->actingAs($other)->post('/people_credentials', [
        'people_id' => $person->id,
        'credential_type' => PeopleCredential::TYPE_NFC_CARD,
        'credential_uid' => 'UID-IDOR-1',
    ])->assertSessionHasErrors('people_id');

    // Admin binds credential
    $this->actingAs($admin)->post('/people_credentials', [
        'people_id' => $person->id,
        'credential_type' => PeopleCredential::TYPE_NFC_CARD,
        'credential_uid' => 'UID-VALID-1',
        'label' => 'Primary Card',
        'is_active' => '1',
    ])->assertRedirect(route('people_credentials'));

    $cred = PeopleCredential::where('credential_uid', 'UID-VALID-1')->first();
    expect($cred)->not->toBeNull()->and($cred->is_active)->toBeTrue();

    // PeopleController::show passes $credentials
    $this->actingAs($admin)
        ->get(route('people.show', $person->id))
        ->assertOk()
        ->assertViewHas('credentials', fn ($creds) => $creds->contains('id', $cred->id));

    // Revoke
    $this->actingAs($admin)
        ->post(route('people_credentials.revoke', $cred->id))
        ->assertRedirect(route('people_credentials.show', $cred->id));

    expect($cred->fresh()->is_active)->toBeFalse()
        ->and($cred->fresh()->revoked_at)->not->toBeNull();

    // Delete
    $this->actingAs($admin)
        ->delete(route('people_credentials.delete', $cred->id))
        ->assertRedirect(route('people_credentials'));

    expect(PeopleCredential::find($cred->id))->toBeNull();
});

test('devices store rejects malformed ip_whitelist with session error', function () {
    $admin = createAdminWithPermissions('dev-ip-val@example.com', [
        'devices', 'devices.store',
    ]);

    $this->actingAs($admin)->post('/devices', [
        'name' => 'Bad IP Terminal',
        'device_uid' => 'bad-ip-01',
        'type' => Device::TYPE_FACE,
        'allowed_methods' => ['face'],
        'is_active' => '1',
        'ip_whitelist' => '192.168.1.999',
    ])->assertSessionHasErrors('ip_whitelist');

    expect(Device::where('device_uid', 'BAD-IP-01')->exists())->toBeFalse();
});
