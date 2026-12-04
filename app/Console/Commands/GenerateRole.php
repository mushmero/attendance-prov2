<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Spatie\Permission\Models\Role;

class GenerateRole extends Command
{
    protected $signature = 'roles:generate {rolename}';

    protected $description = 'Generate role {rolename}';

    public function handle(): int
    {
        $rolename = (string) $this->argument('rolename');

        if (! Role::where('name', $rolename)->exists()) {
            Role::create(['name' => $rolename]);
            $this->info('Create role '.$rolename);
        } else {
            $this->warn('Role '.$rolename.' already exist. Please check.');
        }

        return Command::SUCCESS;
    }
}
