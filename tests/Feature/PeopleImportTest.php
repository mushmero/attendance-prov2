<?php

declare(strict_types=1);

use App\Imports\PeopleImport;
use App\Models\Branch;
use App\Models\Departments;
use App\Models\Levels;
use App\Models\People;
use App\Models\Units;
use App\Models\User;
use App\Services\PeopleNumberGenerator;
use Illuminate\Http\UploadedFile;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

function createImportUser(string $email, array $permissions = []): User
{
    $user = User::create([
        'name' => 'Import Admin',
        'email' => $email,
        'password' => bcrypt('StrongP@ssw0rd123!'),
    ]);

    $role = Role::firstOrCreate(['name' => 'ImportRole-'.$user->id, 'guard_name' => 'web']);
    foreach ($permissions as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        $role->givePermissionTo($perm);
    }
    $user->assignRole($role);

    return $user;
}

test('PeopleImport imports valid rows with auto-generated people_no and reports row-level errors', function () {
    $owner = createImportUser('import-unit@example.com');
    Levels::create(['name' => 'Executive', 'tag' => 'EXEC', 'user_id' => $owner->id]);
    Departments::create(['name' => 'Engineering', 'tag' => 'ENG', 'user_id' => $owner->id]);
    Units::create(['name' => 'Platform', 'tag' => 'PLT', 'user_id' => $owner->id]);
    Branch::create(['name' => 'HQ', 'code' => 'HQ-IMP', 'timezone' => 'UTC', 'user_id' => $owner->id]);

    $import = new PeopleImport(
        userId: $owner->id,
        peopleNumberGenerator: app(PeopleNumberGenerator::class),
    );

    $import->collection(collect([
        collect([
            'fullname' => 'Alice Tan',
            'level' => 'EXEC',
            'department' => 'ENG',
            'unit' => 'PLT',
            'branch' => 'HQ-IMP',
            'gender' => 'Female',
            'employment_status' => 'active',
            'joined_at' => '2026-10-01',
        ]),
        collect([
            'fullname' => '',
            'level' => 'EXEC',
        ]),
        collect([
            'fullname' => 'Bob Lee',
            'level' => 'EXEC',
            'department' => 'NONEXISTENT',
        ]),
    ]));

    expect($import->getImportedCount())->toBe(1)
        ->and($import->getErrors())->toHaveCount(2);

    $alice = People::where('fullname', 'Alice Tan')->first();
    expect($alice)->not->toBeNull()
        ->and($alice->people_no)->toStartWith('MY')
        ->and($alice->employment_status)->toBe('active');
});

test('people_import template download and CSV upload endpoint work end-to-end', function () {
    $owner = createImportUser('import-http@example.com', ['people_import', 'people_import.template', 'people_import.store']);
    Levels::create(['name' => 'L1', 'tag' => 'L1', 'user_id' => $owner->id]);
    Departments::create(['name' => 'HR', 'tag' => 'HR', 'user_id' => $owner->id]);

    $this->actingAs($owner)
        ->get('/people_import/template')
        ->assertOk()
        ->assertHeader('content-disposition');

    $csvContent = implode("\n", [
        'fullname,level,department,unit,branch,gender,employment_status,joined_at',
        'Charlie Wong,L1,HR,,,Male,probation,2026-11-15',
        'Invalid Row,UNKNOWN_LEVEL,HR,,,Male,active,2026-11-15',
    ]);

    $file = UploadedFile::fake()->createWithContent('staff.csv', $csvContent);

    $this->actingAs($owner)
        ->post('/people_import', ['file' => $file])
        ->assertRedirect('/people_import')
        ->assertSessionHas('import_errors');

    expect(People::where('fullname', 'Charlie Wong')->where('employment_status', 'probation')->exists())->toBeTrue();
});
