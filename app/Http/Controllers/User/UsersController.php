<?php

declare(strict_types=1);

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Traits\UsersTrait;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UsersController extends Controller
{
    public function __construct()
    {
        $this->middleware('autologout');
    }

    public function index(): View
    {
        $data = [];
        $users = User::withTrashed()->with('roles')->get();
        $heads = [
            'Name',
            'Email',
            'Roles',
            'Member Since',
            ['label' => 'Actions', 'no-export' => true, 'width' => 5],
        ];

        foreach ($users as $user) {
            $roleNames = $user->getRoleNames()->toArray();
            $isSuperadmin = in_array('Superadmin', $roleNames, true);
            $isTrashed = $user->trashed();

            $data[] = [
                e($user->name),
                e($user->email),
                e(implode(',', $roleNames)),
                Carbon::parse($user->created_at)->format('d F Y'),
                $this->renderActionButtons(
                    editUrl: route('users.edit', $user->id),
                    deleteUrl: route('users.delete', $user->id),
                    showUrl: route('users.show', $user->id),
                    restoreUrl: route('users.restore', $user->id),
                    disableEdit: $isTrashed,
                    disableDelete: $isSuperadmin || $isTrashed,
                    disableShow: $isTrashed,
                    disableRestore: ! $isTrashed,
                ),
            ];
        }

        $config = [
            'data' => $data,
            'order' => [[0, 'asc']],
            'columns' => [null, null, null, null, null],
        ];

        return view('lapdash::users.list', [
            'heads' => $heads,
            'config' => $config,
        ]);
    }

    public function create(): View
    {
        $roles = Role::pluck('name', 'name')->all();
        $config = [
            'placeholder' => 'Select required roles',
            'allowClear' => true,
        ];

        return view('lapdash::users.create', compact('roles', 'config'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'roles' => ['required', 'array'],
            'roles.*' => ['string', 'exists:roles,name'],
        ]);

        $store = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        $store->syncRoles($validated['roles']);

        if ($store) {
            flash('User created successfully')->success();
        } else {
            flash('Unable to create user')->error();
        }

        return back();
    }

    public function show(string|int $id): View
    {
        $user = User::findOrFail($id);

        return view('lapdash::users.show', compact('user'));
    }

    public function edit(string|int $id): View
    {
        $config = [
            'placeholder' => 'Select required roles',
            'allowClear' => true,
        ];
        $user = User::findOrFail($id);
        $roles = Role::pluck('name', 'name')->all();
        $userRole = $user->roles->pluck('name', 'name')->all();

        return view('lapdash::users.edit', compact('user', 'roles', 'userRole', 'config'));
    }

    public function update(Request $request, string|int $id): RedirectResponse
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'confirmed', Password::defaults()],
            'roles' => ['required', 'array'],
            'roles.*' => ['string', 'exists:roles,name'],
        ]);

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $updated = $user->update($data);

        DB::table('model_has_roles')->where('model_id', $user->id)->delete();
        $user->syncRoles($validated['roles']);

        if ($updated) {
            flash('User updated successfully')->success();
        } else {
            flash('Unable to update user')->error();
        }

        return back();
    }

    public function destroy(string|int $id): RedirectResponse
    {
        $user = User::findOrFail($id);
        abort_if($user->hasRole('Superadmin'), 403, 'Cannot delete Superadmin user.');

        UsersTrait::delete($user->id);
        flash('User deleted successfully')->success();

        return redirect()->route('users');
    }

    public function restore(string|int $id): RedirectResponse
    {
        User::withTrashed()->findOrFail($id);
        UsersTrait::restore($id);
        flash('User restored successfully')->success();

        return redirect()->route('users');
    }
}
