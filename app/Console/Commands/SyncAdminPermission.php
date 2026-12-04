<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class SyncAdminPermission extends Command
{
    protected $signature = 'permissions:syncadmin';

    protected $description = 'Sync superadmin to all permission';

    public function handle(): int
    {
        $role = Role::where('name', 'Superadmin')->first();
        if (! $role) {
            $this->error('Superadmin role not found.');

            return Command::FAILURE;
        }

        $permissions = Permission::pluck('id', 'id')->all();
        $role->syncPermissions($permissions);

        $this->info('Sync all permissions to superadmin');

        return Command::SUCCESS;
    }
}
