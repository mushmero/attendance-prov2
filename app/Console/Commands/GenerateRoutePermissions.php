<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Helpers\Helper;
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
                Permission::findOrCreate((string) $single, 'web');
            }
        } else {
            foreach (Route::getRoutes()->getRoutes() as $route) {
                $middleware = $route->getAction()['middleware'] ?? [];
                $name = $route->getName();
                if ($name && is_array($middleware) && (in_array('permission', $middleware, true) || in_array($name, Helper::getSystemModules(), true))) {
                    Permission::findOrCreate($name, 'web');
                }
            }

            foreach (Helper::getSystemModules() as $systemModule) {
                Permission::findOrCreate($systemModule, 'web');
            }
        }

        $this->info('Permission routes added successfully.');

        return Command::SUCCESS;
    }
}
