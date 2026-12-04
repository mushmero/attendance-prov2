<?php

declare(strict_types=1);

namespace App\Http\Controllers\Module;

use App\Helpers\Helper;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePeopleRequest;
use App\Models\Branch;
use App\Models\Departments;
use App\Models\Levels;
use App\Models\People;
use App\Models\Units;
use App\Models\User;
use App\Services\PeopleNumberGenerator;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PeopleController extends Controller
{
    protected string $title = 'People';

    public function __construct(
        private readonly PeopleNumberGenerator $peopleNumberGenerator,
    ) {
        $this->middleware('autologout');
    }

    public function index(): View
    {
        $data = [];
        $user = auth()->user();
        $managerProfileId = $user?->peopleProfile?->id;

        $array = People::query()
            ->with(['level', 'department', 'unit', 'branch'])
            ->when(! $user?->hasRole('Superadmin'), static function ($query) use ($user, $managerProfileId): void {
                $query->where(static function ($scoped) use ($user, $managerProfileId): void {
                    $scoped->where('user_id', $user?->id);
                    if ($managerProfileId !== null) {
                        $scoped->orWhere('supervisor_id', $managerProfileId);
                    }
                });
            })
            ->get();

        $heads = [
            'Fullname',
            'Level',
            'Department',
            'Unit',
            'ID No',
            ['label' => 'Actions', 'no-export' => true, 'width' => 5],
        ];

        foreach ($array as $arr) {
            $data[] = [
                e($arr->fullname),
                e($arr->level?->name ?? ''),
                e($arr->department?->name ?? ''),
                e($arr->unit?->name ?? ''),
                e($arr->people_no),
                $this->renderActionButtons(
                    editUrl: route('people.edit', $arr->id),
                    deleteUrl: route('people.delete', $arr->id),
                    showUrl: route('people.show', $arr->id),
                ),
            ];
        }

        $config = [
            'data' => $data,
            'order' => [[0, 'asc']],
            'columns' => [null, null, null, null, null, null],
        ];

        return view('modules.people.list', [
            'heads' => $heads,
            'config' => $config,
            'title' => $this->title,
            'table_title' => $this->title.' List',
        ]);
    }

    public function create(): View
    {
        return view('modules.people.create', array_merge(
            $this->formSelectData(),
            [
                'title' => $this->title,
                'table_title' => 'Create '.$this->title,
            ]
        ));
    }

    public function store(StorePeopleRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $store = People::create([
            'fullname' => $validated['fullname'],
            'gender' => $validated['gender'] ?? null,
            'address' => $validated['address'] ?? null,
            'city' => $validated['city'] ?? null,
            'postal_code' => $validated['postal_code'] ?? null,
            'state' => $validated['state'] ?? null,
            'country' => $validated['country'] ?? null,
            'level_id' => $validated['level'],
            'department_id' => $validated['department'] ?? null,
            'unit_id' => $validated['unit'] ?? null,
            'branch_id' => $validated['branch_id'] ?? null,
            'supervisor_id' => $validated['supervisor_id'] ?? null,
            'account_user_id' => $validated['account_user_id'] ?? null,
            'employment_status' => $validated['employment_status'] ?? People::STATUS_ACTIVE,
            'joined_at' => $validated['joined_at'] ?? null,
            'user_id' => auth()->id(),
            'people_no' => $this->peopleNumberGenerator->generate(
                'MY',
                $validated['department'] ?? null,
                $validated['unit'] ?? null,
            ),
        ]);

        if ($store) {
            flash($this->title.' created successfully')->success();
        } else {
            flash('Unable to create '.$this->title)->error();
        }

        return back();
    }

    public function show(string $id): View
    {
        $data = $this->findAuthorizedOrFail($id, 'view');
        $data->load(['branch', 'supervisor', 'accountUser']);

        $now = Carbon::now();
        $monthStart = $now->copy()->startOfMonth()->toDateTimeString();
        $monthEnd = $now->copy()->endOfMonth()->toDateTimeString();

        $performance = [
            'total_normal' => $data->attendance()->where('status', 'Normal')->count(),
            'total_late' => $data->attendance()->where('status', 'Late')->count(),
            'month_normal' => $data->attendance()->where('status', 'Normal')->whereBetween('created_at', [$monthStart, $monthEnd])->count(),
            'month_late' => $data->attendance()->where('status', 'Late')->whereBetween('created_at', [$monthStart, $monthEnd])->count(),
        ];

        return view('modules.people.show', [
            'data' => $data,
            'title' => $this->title,
            'table_title' => 'Detail '.$this->title,
            'table_kpi_title' => 'Performance Index',
            'performance' => $performance,
            'credentials' => $data->credentials()->orderByDesc('id')->get(),
        ]);
    }

    public function edit(string $id): View
    {
        $data = $this->findAuthorizedOrFail($id, 'update');

        return view('modules.people.edit', array_merge(
            $this->formSelectData((int) $data->id),
            [
                'data' => $data,
                'title' => $this->title,
                'table_title' => 'Edit '.$this->title,
            ]
        ));
    }

    public function update(StorePeopleRequest $request, string $id): RedirectResponse
    {
        $person = $this->findAuthorizedOrFail($id, 'update');
        $validated = $request->validated();

        $updated = $person->update([
            'fullname' => $validated['fullname'],
            'gender' => $validated['gender'] ?? null,
            'address' => $validated['address'] ?? null,
            'city' => $validated['city'] ?? null,
            'postal_code' => $validated['postal_code'] ?? null,
            'state' => $validated['state'] ?? null,
            'country' => $validated['country'] ?? null,
            'level_id' => $validated['level'],
            'department_id' => $validated['department'] ?? null,
            'unit_id' => $validated['unit'] ?? null,
            'branch_id' => $validated['branch_id'] ?? null,
            'supervisor_id' => $validated['supervisor_id'] ?? null,
            'account_user_id' => $validated['account_user_id'] ?? null,
            'employment_status' => $validated['employment_status'] ?? $person->employment_status ?? People::STATUS_ACTIVE,
            'joined_at' => $validated['joined_at'] ?? null,
        ]);

        if ($updated) {
            flash($this->title.' updated successfully')->success();
        } else {
            flash('Unable to update '.$this->title)->error();
        }

        return back();
    }

    public function destroy(string $id): RedirectResponse
    {
        $person = $this->findAuthorizedOrFail($id, 'delete');
        $person->delete();

        flash($this->title.' deleted successfully')->success();

        return redirect()->route('people');
    }

    private function findAuthorizedOrFail(string $id, string $ability = 'view'): People
    {
        $person = People::query()->findOrFail($id);

        abort_unless(Gate::allows($ability, $person), 404);

        return $person;
    }

    /**
     * @return array<string, mixed>
     */
    private function formSelectData(?int $excludePersonId = null): array
    {
        $user = auth()->user();
        $isSuperadmin = $user?->hasRole('Superadmin') ?? false;

        $branches = Branch::query()
            ->where('is_active', true)
            ->when(! $isSuperadmin, static function ($query) use ($user): void {
                $query->where('user_id', $user?->id);
            })
            ->orderBy('name')
            ->get();

        $supervisors = People::query()
            ->when(! $isSuperadmin, static function ($query) use ($user): void {
                $query->where('user_id', $user?->id);
            })
            ->when($excludePersonId !== null, static function ($query) use ($excludePersonId): void {
                $query->where('id', '!=', $excludePersonId);
            })
            ->orderBy('fullname')
            ->get();

        $accountUsers = User::query()
            ->when(! $isSuperadmin, static function ($query) use ($excludePersonId): void {
                $query->whereDoesntHave('roles', static function ($roleQuery): void {
                    $roleQuery->where('name', 'Superadmin');
                })->where(static function ($linkQuery) use ($excludePersonId): void {
                    $linkQuery->whereDoesntHave('peopleProfile');
                    if ($excludePersonId !== null) {
                        $linkQuery->orWhereHas('peopleProfile', static function ($profileQuery) use ($excludePersonId): void {
                            $profileQuery->where('id', $excludePersonId);
                        });
                    }
                });
            })
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return [
            'gender' => ['Male', 'Female', 'Prefer Not To Say'],
            'configGender' => ['placeholder' => 'Select gender', 'allowClear' => true],
            'countries' => Helper::getCountryList(),
            'configCountry' => ['placeholder' => 'Select country', 'allowClear' => true],
            'levels' => Levels::all(),
            'configLevel' => ['placeholder' => 'Select level', 'allowClear' => true],
            'departments' => Departments::all(),
            'configDepartment' => ['placeholder' => 'Select department', 'allowClear' => true],
            'units' => Units::all(),
            'configUnit' => ['placeholder' => 'Select unit', 'allowClear' => true],
            'branches' => $branches,
            'configBranch' => ['placeholder' => 'Select branch', 'allowClear' => true],
            'supervisors' => $supervisors,
            'configSupervisor' => ['placeholder' => 'Select supervisor', 'allowClear' => true],
            'accountUsers' => $accountUsers,
            'configAccountUser' => ['placeholder' => 'Link login account', 'allowClear' => true],
            'employmentStatuses' => People::EMPLOYMENT_STATUSES,
        ];
    }
}
