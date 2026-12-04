<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->createAdminUser();
    }

    public function createAdminUser(): void
    {
        if (app()->environment('production') && empty(env('ADMIN_SEED_PASSWORD'))) {
            $this->command?->warn('Skipping AdminUserSeeder in production: set ADMIN_SEED_PASSWORD to seed an admin account.');

            return;
        }

        $email = env('ADMIN_SEED_EMAIL', 'admin@lapdash.com');
        $password = env('ADMIN_SEED_PASSWORD') ?: Str::password(20);

        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => 'Super Admin',
                'password' => Hash::make($password),
                'created_at' => Carbon::now(),
            ]
        );

        $role = Role::firstOrCreate(['name' => 'Superadmin', 'guard_name' => 'web']);
        $permissions = Permission::pluck('id', 'id')->all();
        $role->syncPermissions($permissions);

        if (! $user->hasRole($role->name)) {
            $user->assignRole([$role->id]);
        }
    }
}
