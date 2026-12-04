<?php

declare(strict_types=1);

namespace App\Http\Traits;

use App\Helpers\Helper;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;

trait UsersTrait
{
    public static function userRole(): string
    {
        return 'Users';
    }

    public static function systemModules(): array
    {
        $systemModules = Helper::getSystemModules();
        $system = [];

        foreach ($systemModules as $systemModule) {
            $system['system'][] = $systemModule;
        }

        return $system;
    }

    public static function customModules(): array
    {
        $allModules = Helper::getModulesFromRoute();
        $systemModules = Helper::getSystemModules();
        $structuredModules = [];

        foreach (array_diff($allModules, $systemModules) as $module) {
            if (str_contains($module, '.')) {
                $explode = explode('.', $module);
                $structuredModules[$explode[0]][] = $explode[1];
            } else {
                $structuredModules[$module][] = $module;
            }
        }

        return $structuredModules;
    }

    public static function getSelectedPermissionsId(array $permissions): array
    {
        $permissionID = [];
        foreach ($permissions as $permission) {
            $explodePermission = explode('.', $permission);
            if (count($explodePermission) === 2 && $explodePermission[0] === $explodePermission[1]) {
                $permissionID[] = Permission::findByName($explodePermission[1]);
            } else {
                $permissionID[] = Permission::findByName($permission);
            }
        }

        return $permissionID;
    }

    public static function generatePassword(string $string): string
    {
        return Hash::make($string);
    }

    public static function findUserByEmail(string $email): ?User
    {
        return User::where('email', $email)->first();
    }

    public static function findUserById(int|string $id): ?User
    {
        return User::where('id', $id)->first();
    }

    public static function delete(int|string $id): bool
    {
        User::where('id', $id)->update([
            'deleted_at' => Carbon::now(),
            'deleted_by' => auth()->id(),
        ]);

        return true;
    }

    public static function restore(int|string $id): bool
    {
        User::withTrashed()->where('id', $id)->update(['deleted_by' => null]);
        User::withTrashed()->where('id', $id)->restore();

        return true;
    }
}
