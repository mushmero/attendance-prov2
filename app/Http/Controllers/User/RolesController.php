<?php

declare(strict_types=1);

namespace App\Http\Controllers\User;

use App\Helpers\Helper;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesController extends Controller
{
    public function __construct()
    {
        $this->middleware('autologout');
    }

    public function index(): View
    {
        $data = [];
        $user = Auth::user();
        $roles = Role::all();
        $heads = [
            'Name',
            ['label' => 'Actions', 'no-export' => true, 'width' => 5],
        ];

        $isSuperadmin = $user && in_array('Superadmin', $user->getRoleNames()->toArray(), true);

        foreach ($roles as $role) {
            $data[] = [
                e($role->name),
                $this->renderActionButtons(
                    editUrl: route('roles.edit', $role->id),
                    deleteUrl: route('roles.delete', $role->id),
                    showUrl: route('roles.show', $role->id),
                    disableDelete: ! $isSuperadmin && $role->name === 'Superadmin',
                ),
            ];
        }

        $config = [
            'data' => $data,
            'order' => [[0, 'asc']],
            'columns' => [null, null],
        ];

        return view('lapdash::roles.list', [
            'heads' => $heads,
            'config' => $config,
        ]);
    }

    public function create(): View
    {
        $permissions = $this->customModules();
        $systemPermissions = $this->systemModules();
        $config = [
            'placeholder' => 'Select required permissions',
            'allowClear' => true,
        ];

        return view('lapdash::roles.create', compact('systemPermissions', 'permissions', 'config'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:roles,name'],
            'systemPermissions' => ['nullable', 'array'],
            'permissions' => ['nullable', 'array'],
        ]);

        $selectedPermissions = array_merge(
            $validated['systemPermissions'] ?? [],
            $validated['permissions'] ?? []
        );
        $permissions = $this->getSelectedPermissionsId($selectedPermissions);

        $role = Role::create(['name' => $validated['name']]);
        $role->syncPermissions($permissions);

        flash('Role created successfully')->success();

        return back();
    }

    public function show(string|int $id): View
    {
        $role = Role::findOrFail($id);
        $permissions = $this->customModules();
        $systemPermissions = $this->systemModules();

        $permittedPermissions = $role->permissions->pluck('name')->all();

        return view('lapdash::roles.show', compact('role', 'permissions', 'systemPermissions', 'permittedPermissions'));
    }

    public function edit(string|int $id): View
    {
        $role = Role::findOrFail($id);
        $permissions = $this->customModules();
        $systemPermissions = $this->systemModules();

        $permittedPermissions = $role->permissions->pluck('name')->all();

        return view('lapdash::roles.edit', compact('role', 'permissions', 'systemPermissions', 'permittedPermissions'));
    }

    public function update(Request $request, string|int $id): RedirectResponse
    {
        $role = Role::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('roles', 'name')->ignore($role->id)],
            'systemPermissions' => ['nullable', 'array'],
            'permissions' => ['nullable', 'array'],
        ]);

        $selectedPermissions = array_merge(
            $validated['systemPermissions'] ?? [],
            $validated['permissions'] ?? []
        );
        $permissions = $this->getSelectedPermissionsId($selectedPermissions);

        $role->name = $validated['name'];
        $role->save();
        $role->syncPermissions($permissions);

        flash('Role updated successfully')->success();

        return back();
    }

    public function destroy(string|int $id): RedirectResponse
    {
        $role = Role::findOrFail($id);
        abort_if($role->name === 'Superadmin', 403, 'Cannot delete Superadmin role.');

        $role->delete();
        flash('Role deleted successfully')->success();

        return redirect()->route('roles');
    }

    private function systemModules(): array
    {
        $system = [];
        foreach (Helper::getSystemModules() as $systemModule) {
            $system['system'][] = $systemModule;
        }

        return $system;
    }

    private function customModules(): array
    {
        $allModules = Helper::getModulesFromRoute();
        $systemModules = Helper::getSystemModules();
        $structuredModules = [];

        foreach (array_diff($allModules, $systemModules) as $module) {
            if (str_contains($module, '.')) {
                $explode = explode('.', $module, 2);
                $structuredModules[$explode[0]][] = $explode[1];
            } else {
                $structuredModules[$module][] = $module;
            }
        }

        foreach ($structuredModules as $moduleKey => $actions) {
            $structuredModules[$moduleKey] = array_values(array_unique($actions));
        }

        return $structuredModules;
    }

    private function getSelectedPermissionsId(array $permissions): array
    {
        $permissionID = [];
        foreach ($permissions as $permission) {
            $explodePermission = explode('.', (string) $permission);
            $name = (count($explodePermission) === 2 && $explodePermission[0] === $explodePermission[1])
                ? $explodePermission[1]
                : (string) $permission;

            if ($name !== '') {
                $permissionID[] = Permission::findOrCreate($name, 'web');
            }
        }

        return $permissionID;
    }
}
