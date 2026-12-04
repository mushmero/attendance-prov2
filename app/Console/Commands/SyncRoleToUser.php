<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Role;

class SyncRoleToUser extends Command
{
    protected $signature = 'permissions:assignrole {role} {user}';

    protected $description = 'Assign single role to user based on email';

    public function handle(): int
    {
        $role = (string) $this->argument('role');
        $user = (string) $this->argument('user');

        $userExist = User::where('email', $user)->first();
        $roleExist = Role::where('name', $role)->first();

        if ($userExist && $roleExist) {
            if (! in_array($role, $userExist->getRoleNames()->toArray(), true)) {
                $userExist->assignRole($role);
                $this->info('Assign '.$role.' to user '.$user.' success');
            } else {
                $this->info('Role '.$role.' already assigned to user '.$user);
            }

            return Command::SUCCESS;
        }

        $this->error('Role and/or User not exist. Please contact admin');

        return Command::FAILURE;
    }
}
