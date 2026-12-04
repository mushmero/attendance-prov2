<?php

declare(strict_types=1);

namespace App\Helpers;

use App\Models\AppSetting;
use App\Models\AppVersion;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use PragmaRX\Countries\Package\Countries;

class Helper
{
    public static function appVer(): string
    {
        $appsVersion = AppVersion::first();
        if (! empty($appsVersion)) {
            return $appsVersion->major.'.'.$appsVersion->minor.'.'.$appsVersion->build.'_'.$appsVersion->date.' '.$appsVersion->uuid;
        }

        return '1.0.0';
    }

    public static function companyName(): string
    {
        try {
            return (string) Cache::remember('app:company_name', 3600, static function (): string {
                if (Schema::hasTable('module_appsetting')) {
                    $setting = AppSetting::query()->where('parameter', 'company_name')->first();
                    if ($setting !== null && filled($setting->value)) {
                        return trim((string) $setting->value);
                    }
                }

                return (string) config('adminlte.title', config('app.name', 'Attendance Pro'));
            });
        } catch (\Throwable) {
            return (string) config('adminlte.title', config('app.name', 'Attendance Pro'));
        }
    }

    public static function generateRandomString(int $length = 10, string $method = 'mixed'): string
    {
        $characters = match ($method) {
            'alphabetOnly' => 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ',
            'alphaUpper' => 'ABCDEFGHIJKLMNOPQRSTUVWXYZ',
            'alphaLower' => 'abcdefghijklmnopqrstuvwxyz',
            default => '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ',
        };

        $charactersLength = strlen($characters);
        $randomString = '';
        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[random_int(0, $charactersLength - 1)];
        }

        return $randomString;
    }

    public static function generateRandomNumber(int $length = 4): string
    {
        $result = '';
        for ($i = 0; $i < $length; $i++) {
            $result .= (string) random_int(0, 9);
        }

        return $result;
    }

    public static function getModulesFromMenu(): array
    {
        $menu = config('adminlte.menu', []);
        $modules = [];

        foreach ($menu as $m) {
            if (isset($m['text'], $m['url'])) {
                $modules[] = $m['text'];
            }
            if (isset($m['submenu'])) {
                foreach ($m['submenu'] as $sub) {
                    if (isset($sub['text'], $sub['url'])) {
                        $modules[] = $sub['text'];
                    }
                }
            }
        }

        return $modules;
    }

    public static function getCurrentRoutePrefix(): string
    {
        $prefix = (string) (request()->route()?->getPrefix() ?? '');
        $parts = explode('/', $prefix);

        return $parts[1] ?? '';
    }

    public static function getModulesFromRoute(): array
    {
        $modules = [];
        $routes = Route::getRoutes()->getRoutes();

        foreach ($routes as $route) {
            $middleware = $route->getAction()['middleware'] ?? null;
            if (is_array($middleware)) {
                if ($route->getName() !== '' && $route->getName() !== null && $route->uri() !== '/' && in_array('permission', $middleware, true)) {
                    $modules[] = $route->getName();
                }
            }
        }

        return $modules;
    }

    public static function getSystemModules(): array
    {
        return [
            'adminlte.darkmode.toggle',
            'login',
            'logout',
            'register',
            'password.request',
            'password.email',
            'password.reset',
            'password.update',
            'password.confirm',
        ];
    }

    public static function formatDate(mixed $date, string $timezone = 'Asia/Kuala_Lumpur', string $format = 'd-m-Y H:i:s'): string
    {
        if (is_null($date) || $date === '') {
            return 'Date empty';
        }

        return Carbon::parse($date)->setTimezone($timezone)->format($format);
    }

    public static function bgcolor(): array
    {
        return [
            'bg-navy' => 'bg-navy',
            'bg-olive' => 'bg-olive',
            'bg-lime' => 'bg-lime',
            'bg-fuchsia' => 'bg-fuchsia',
            'bg-maroon' => 'bg-maroon',
            'bg-blue' => 'bg-blue',
            'bg-indigo' => 'bg-indigo',
            'bg-purple' => 'bg-purple',
            'bg-pink' => 'bg-pink',
            'bg-red' => 'bg-red',
            'bg-orange' => 'bg-orange',
            'bg-yellow' => 'bg-yellow',
            'bg-green' => 'bg-green',
            'bg-teal' => 'bg-teal',
            'bg-cyan' => 'bg-cyan',
            'bg-white' => 'bg-white',
            'bg-gray' => 'bg-gray',
            'bg-gray-dark' => 'bg-gray-dark',
            'bg-gray-light' => 'bg-gray-light',
            'bg-black' => 'bg-black',
            'bg-success' => 'bg-success',
            'bg-danger' => 'bg-danger',
            'bg-info' => 'bg-info',
            'bg-warning' => 'bg-warning',
            'bg-light' => 'bg-light',
            'bg-dark' => 'bg-dark',
            'bg-primary' => 'bg-primary',
            'bg-secondary' => 'bg-secondary',
        ];
    }

    public static function textcolor(): array
    {
        return [
            'text-white' => 'text-white',
            'text-primary' => 'text-primary',
            'text-secondary' => 'text-secondary',
            'text-success' => 'text-success',
            'text-info' => 'text-info',
            'text-warning' => 'text-warning',
            'text-danger' => 'text-danger',
            'text-light' => 'text-light',
            'text-dark' => 'text-dark',
            'text-body' => 'text-body',
            'text-muted' => 'text-muted',
            'text-black-50' => 'text-black-50',
            'text-white-50' => 'text-white-50',
        ];
    }

    public static function gettextcolor(string $color): string
    {
        $lightColor = ['bg-lime', 'bg-orange', 'bg-yellow', 'bg-white', 'bg-gray-light', 'bg-warning', 'bg-light'];

        return in_array($color, $lightColor, true) ? 'text-dark' : 'text-white';
    }

    public static function urlHasPermission(?string $url = null): bool
    {
        $authUser = auth()->user();
        if (! $authUser || empty($url)) {
            return false;
        }

        $allRoutes = Route::getRoutes()->getRoutesByName();

        foreach ($allRoutes as $route) {
            $middleware = $route->getAction()['middleware'] ?? null;
            if (is_array($middleware)) {
                if ($route->getName() !== '' && $route->uri() !== '/' && in_array('permission', $middleware, true)) {
                    $prefix = (string) $route->getPrefix();
                    if ($prefix !== '') {
                        $segments = explode('/', $prefix);
                        if (($segments[1] ?? $segments[0] ?? '') === $url) {
                            return $authUser->can($route->getAction()['as']);
                        }
                    }
                }
            }
        }

        return false;
    }

    public static function transformArray(mixed $old_array): ?array
    {
        if (empty($old_array)) {
            return null;
        }

        $new_array = [];
        foreach ($old_array as $key => $value) {
            foreach ($value as $k => $v) {
                $new_array[$k] = $v;
            }
            unset($old_array[$key]);
        }

        return $new_array;
    }

    public static function getCountryList(): ?array
    {
        $countries = Countries::all()
            ->map(function ($country) {
                $commonName = $country->name->common;
                $languages = $country->languages ?? collect();
                $language = $languages->keys()->first() ?? null;
                $nativeNames = $country->name->native ?? null;
                $native = null;

                if (filled($language) && filled($nativeNames) && filled($nativeNames[$language] ?? null)) {
                    $native = $nativeNames[$language]['common'] ?? null;
                }

                if (blank($native) && filled($nativeNames)) {
                    $native = $nativeNames->first()['common'] ?? null;
                }

                $native = $native ?? $commonName;

                if ($native !== $commonName && filled($native)) {
                    $native = "$native ($commonName)";
                }

                return [$country->cca2 => $native];
            })->values();

        return self::transformArray($countries);
    }

    public static function getCountryByCca2(string $cca2 = ''): object
    {
        $country = Countries::where('cca2', $cca2)
            ->map(function ($country) {
                $commonName = $country->name->common;
                $languages = $country->languages ?? collect();
                $language = $languages->keys()->first() ?? null;
                $nativeNames = $country->name->native ?? null;
                $native = null;

                if (filled($language) && filled($nativeNames) && filled($nativeNames[$language] ?? null)) {
                    $native = $nativeNames[$language]['common'] ?? null;
                }

                if (blank($native) && filled($nativeNames)) {
                    $native = $nativeNames->first()['common'] ?? null;
                }

                $native = $native ?? $commonName;

                if ($native !== $commonName && filled($native)) {
                    $native = "$native ($commonName)";
                }

                return ['name' => $native];
            });

        return (object) (self::transformArray($country) ?? []);
    }

    public static function generataPeopleNo(string $initial = '', string $department_tag = '', string $unit_tag = ''): string
    {
        if (empty($initial)) {
            $initial = self::generateRandomString(3, 'alphaUpper');
        }

        $year = Carbon::now()->format('Y');

        if (! empty($department_tag) && ! empty($unit_tag)) {
            return $initial.$year.$department_tag.'-'.$unit_tag.self::generateRandomNumber(4);
        }

        if (! empty($department_tag)) {
            return $initial.$year.$department_tag.self::generateRandomNumber(4);
        }

        if (! empty($unit_tag)) {
            return $initial.$year.$unit_tag.self::generateRandomNumber(4);
        }

        return $initial.$year.self::generateRandomString(4, 'alphaUpper').self::generateRandomNumber(4);
    }

    public static function countVal(mixed $array = []): array
    {
        $a = $b = [];
        if (count($array) > 0) {
            foreach ($array as $arr) {
                foreach ($arr as $k => $v) {
                    $b[$k] = $v ? count($v) : 0;
                }
                $a[] = $b;
            }
        } else {
            $a = [0];
        }

        return $a;
    }

    public static function convertToLabel(mixed $array = []): array
    {
        $a = [];
        foreach ($array as $key => $value) {
            $a[] = $key;
        }

        return $a;
    }
}
