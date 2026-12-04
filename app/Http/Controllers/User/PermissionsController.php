<?php

declare(strict_types=1);

namespace App\Http\Controllers\User;

use App\Helpers\Helper;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;

class PermissionsController extends Controller
{
    public function __construct()
    {
        $this->middleware('autologout');
    }

    public function index(): View
    {
        $data = [];
        $permissions = Permission::all();
        $heads = [
            'Name',
            'Module',
            ['label' => 'Actions', 'no-export' => true, 'width' => 5],
        ];

        foreach ($permissions as $permission) {
            $data[] = [
                e($permission->name),
                e(explode('.', $permission->name)[0]),
                $this->renderActionButtons(showUrl: route('permissions.show', $permission->id)),
            ];
        }

        $config = [
            'data' => $data,
            'order' => [[0, 'asc']],
            'columns' => [null, null, null],
        ];

        return view('lapdash::permissions.list', [
            'heads' => $heads,
            'config' => $config,
        ]);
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
        $permission = Permission::findOrFail($id);

        return view('lapdash::permissions.show', compact('permission'));
    }

    public function edit(string|int $id): View
    {
        $modules = Helper::getModulesFromRoute();
        $permission = Permission::findOrFail($id);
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
        flash('Permission delete successfully')->success();

        return back();
    }
}
