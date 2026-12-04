<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Helpers\Helper;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Helper::getModulesFromRoute() as $routeName) {
            Permission::findOrCreate($routeName, 'web');
        }

        foreach (Helper::getSystemModules() as $systemModule) {
            Permission::findOrCreate($systemModule, 'web');
        }

        $superadmin = Role::firstOrCreate(['name' => 'Superadmin', 'guard_name' => 'web']);
        $superadmin->syncPermissions(Permission::pluck('id', 'id')->all());
    }
}
