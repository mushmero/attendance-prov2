<?php

declare(strict_types=1);

namespace App\Http\Controllers\User;

use App\Helpers\Helper;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionsController extends Controller
{
    public function __construct()
    {
        $this->middleware('autologout');
    }

    public function index(): View
    {
        $permissions = Permission::query()
            ->withCount('roles')
            ->orderBy('name')
            ->get();

        $systemModules = Helper::getSystemModules();
        $expectedRoutes = array_values(array_unique(array_merge(
            Helper::getModulesFromRoute(),
            $systemModules
        )));

        $existingNames = $permissions->pluck('name')->all();
        $missingRoutes = array_values(array_diff($expectedRoutes, $existingNames));

        $groupedPermissions = [];
        $data = [];

        foreach ($permissions as $permission) {
            $isSystem = in_array($permission->name, $systemModules, true);
            $moduleKey = $isSystem ? 'system' : explode('.', $permission->name, 2)[0];
            $actionKey = $isSystem
                ? $permission->name
                : (str_contains($permission->name, '.') ? explode('.', $permission->name, 2)[1] : $permission->name);

            $moduleLabel = $this->translateModule($moduleKey);
            $actionLabel = $isSystem
                ? $this->translateAction($permission->name, '')
                : $this->translateAction($actionKey, $moduleKey);

            $groupedPermissions[$moduleKey]['label'] = $moduleLabel;
            $groupedPermissions[$moduleKey]['items'][] = [
                'id' => $permission->id,
                'name' => $permission->name,
                'action_label' => $actionLabel,
                'roles_count' => (int) ($permission->roles_count ?? 0),
            ];

            $rolesCount = (int) ($permission->roles_count ?? 0);
            $rolesBadge = $rolesCount > 0
                ? '<span class="ap-pill ap-pill-success tabular-nums">'.e((string) $rolesCount).'</span>'
                : '<span class="ap-pill ap-pill-neutral tabular-nums">0</span>';

            $data[] = [
                '<span class="font-weight-semibold text-dark">'.e($actionLabel).'</span><div class="small text-muted tabular-nums">'.e($permission->name).'</div>',
                '<span class="ap-pill ap-pill-neutral">'.e($moduleLabel).'</span>',
                $rolesBadge,
                $this->renderActionButtons(
                    showUrl: route('permissions.show', $permission->id),
                    editUrl: route('permissions.edit', $permission->id),
                    deleteUrl: route('permissions.delete', $permission->id),
                ),
            ];
        }

        ksort($groupedPermissions);

        $heads = [
            'Permission',
            'Module',
            ['label' => 'Roles', 'width' => 10],
            ['label' => 'Actions', 'no-export' => true, 'width' => 12],
        ];

        $config = [
            'data' => $data,
            'order' => [[1, 'asc']],
            'columns' => [null, null, null, ['orderable' => false]],
        ];

        $kpis = [
            'total_permissions' => $permissions->count(),
            'module_count' => count($groupedPermissions),
            'missing_count' => count($missingRoutes),
            'roles_count' => Role::count(),
        ];

        return view('lapdash::permissions.list', [
            'heads' => $heads,
            'config' => $config,
            'groupedPermissions' => $groupedPermissions,
            'missingRoutes' => $missingRoutes,
            'kpis' => $kpis,
        ]);
    }

    public function sync(): RedirectResponse
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $created = 0;
        $routes = array_values(array_unique(array_merge(
            Helper::getModulesFromRoute(),
            Helper::getSystemModules()
        )));

        foreach ($routes as $routeName) {
            if (! Permission::where('name', $routeName)->exists()) {
                Permission::findOrCreate($routeName, 'web');
                $created++;
            }
        }

        flash($created > 0
            ? "Synced {$created} missing route permission(s)."
            : 'All route permissions are already up to date.'
        )->success();

        return redirect()->route('permissions');
    }

    public function create(): View
    {
        $modules = Helper::getModulesFromRoute();
        $config = [
            'placeholder' => 'Select module',
            'allowClear' => true,
        ];

        return view('lapdash::permissions.create', compact('modules', 'config'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'modules' => ['required', 'string', 'max:255'],
        ]);

        if (! Permission::where('name', $validated['modules'])->exists()) {
            Permission::create(['name' => $validated['modules']]);
            flash('Permission created successfully')->success();
        } else {
            flash('Permission "'.e($validated['modules']).'" exists')->error();
        }

        return back();
    }

    public function show(string|int $id): View
    {
        $permission = Permission::withCount('roles')->findOrFail($id);

        return view('lapdash::permissions.show', compact('permission'));
    }

    public function edit(string|int $id): View
    {
        $permission = Permission::findOrFail($id);
        $modules = Helper::getModulesFromRoute();
        if (! in_array($permission->name, $modules, true)) {
            array_unshift($modules, $permission->name);
        }

        $config = [
            'placeholder' => 'Select module',
            'allowClear' => true,
        ];

        return view('lapdash::permissions.edit', compact('permission', 'config', 'modules'));
    }

    public function update(Request $request, string|int $id): RedirectResponse
    {
        $permission = Permission::findOrFail($id);

        $validated = $request->validate([
            'modules' => ['required', 'string', 'max:255', Rule::unique('permissions', 'name')->ignore($permission->id)],
        ]);

        $permission->update(['name' => $validated['modules']]);
        flash('Permission updated successfully')->success();

        return back();
    }

    public function destroy(string|int $id): RedirectResponse
    {
        $permission = Permission::findOrFail($id);
        $permission->delete();
        flash('Permission deleted successfully')->success();

        return redirect()->route('permissions');
    }

    private function translateModule(string $moduleKey): string
    {
        $langKey = 'adminlte::permission.'.$moduleKey;

        return Lang::has($langKey)
            ? (string) __($langKey)
            : ucwords(str_replace(['.', '_'], ' ', $moduleKey));
    }

    private function translateAction(string $actionKey, string $moduleKey): string
    {
        if ($moduleKey !== '' && $actionKey === $moduleKey) {
            return (string) __('adminlte::permission.index');
        }

        $flatKey = 'adminlte::permission.'.str_replace('.', '_', $actionKey);
        if (Lang::has($flatKey)) {
            return (string) __($flatKey);
        }

        $nestedKey = 'adminlte::permission.'.$actionKey;
        if (Lang::has($nestedKey)) {
            return (string) __($nestedKey);
        }

        return ucwords(str_replace(['.', '_'], ' ', $actionKey));
    }
}
