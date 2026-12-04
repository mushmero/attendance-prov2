<?php

declare(strict_types=1);

namespace App\Providers;

use App\Listeners\LoginSuccess;
use App\Listeners\LogoutSuccess;
use App\Models\AttendanceRegularization;
use App\Models\Device;
use App\Models\LeaveRequest;
use App\Models\People;
use App\Policies\LeaveRequestPolicy;
use App\Policies\PeoplePolicy;
use App\Policies\RegularizationPolicy;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use JeroenNoten\LaravelAdminLte\AdminLte;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(People::class, PeoplePolicy::class);
        Gate::policy(LeaveRequest::class, LeaveRequestPolicy::class);
        Gate::policy(AttendanceRegularization::class, RegularizationPolicy::class);

        View::addNamespace('lapdash', resource_path('views/lapdash'));
        View::composer('lapdash::page', function (\Illuminate\View\View $v): void {
            $v->with('adminlte', $this->app->make(AdminLte::class));
        });

        if (config('app.force_https')) {
            URL::forceScheme('https');
        }

        Password::defaults(function () {
            $rule = Password::min(12)->mixedCase()->numbers()->symbols();

            return $this->app->environment('testing')
                ? $rule
                : $rule->uncompromised();
        });

        Event::listen(Login::class, LoginSuccess::class);
        Event::listen(Logout::class, LogoutSuccess::class);

        RateLimiter::for('api', static function (Request $request): Limit {
            $device = $request->attributes->get('device');
            $key = $device instanceof Device
                ? 'device:'.$device->id
                : ($request->user()?->id ?: $request->ip());

            return Limit::perMinute(60)->by($key);
        });
    }
}
