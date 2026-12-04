<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;

class GenerateRoutePermissions extends Command
{
    protected $signature = 'permissions:generate {route?*}';

    protected $description = 'Generate permission based on route name';

    public function handle(): int
    {
        $routelist = $this->argument('route');

        if (! empty($routelist)) {
            foreach ($routelist as $single) {
                $this->info('Route :'.$single);
                if (! Permission::where('name', $single)->exists()) {
                    $this->info('Register route '.$single);
                    Permission::create(['name' => $single]);
                }
            }
        } else {
            foreach (Route::getRoutes()->getRoutes() as $route) {
                $middleware = $route->getAction()['middleware'] ?? [];
                if ($route->getName() && is_array($middleware) && in_array('web', $middleware, true)) {
                    if (! Permission::where('name', $route->getName())->exists()) {
                        $this->info('register route '.$route->getName());
                        Permission::create(['name' => $route->getName()]);
                    }
                }
            }
        }

        $this->info('Permission routes added successfully.');

        return Command::SUCCESS;
    }
}
