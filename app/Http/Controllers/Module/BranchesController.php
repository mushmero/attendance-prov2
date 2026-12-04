<?php

declare(strict_types=1);

namespace App\Http\Controllers\Module;

use App\Http\Controllers\Controller;
use App\Http\Requests\BranchRequest;
use App\Models\Branch;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BranchesController extends Controller
{
    protected string $viewPrefix = 'modules.branches';

    protected string $routePrefix = 'branches';

    protected string $title = 'Branches';

    public function __construct()
    {
        $this->middleware('autologout');
    }

    public function index(): View
    {
        $data = [];
        $user = auth()->user();

        $branches = Branch::query()
            ->withCount('people')
            ->when(! $user?->hasRole('Superadmin'), static function ($query) use ($user): void {
                $query->where('user_id', $user?->id);
            })
            ->orderBy('name')
            ->get();

        $heads = [
            'Code',
            'Name',
            'Timezone',
            'Geofence',
            'Staff',
            'Status',
            ['label' => 'Actions', 'no-export' => true, 'width' => 5],
        ];

        foreach ($branches as $branch) {
            $geofence = $branch->hasGeofence()
                ? e((string) $branch->geofence_radius_meters).' m'
                : '-';

            $statusBadge = $branch->is_active
                ? '<span class="badge badge-success">Active</span>'
                : '<span class="badge badge-danger">Inactive</span>';

            $data[] = [
                e($branch->code),
                e($branch->name),
                e($branch->timezone),
                $geofence,
                e((string) $branch->people_count),
                $statusBadge,
                $this->renderActionButtons(
                    editUrl: route($this->routePrefix.'.edit', $branch->id),
                    deleteUrl: route($this->routePrefix.'.delete', $branch->id),
                    showUrl: route($this->routePrefix.'.show', $branch->id),
                ),
            ];
        }

        $config = [
            'data' => $data,
            'order' => [[1, 'asc']],
            'columns' => [null, null, null, null, null, null, null],
        ];

        return view($this->viewPrefix.'.list', [
            'heads' => $heads,
            'config' => $config,
            'title' => $this->title,
            'table_title' => $this->title.' List',
        ]);
    }

    public function create(): View
    {
        return view($this->viewPrefix.'.create', [
            'title' => $this->title,
            'table_title' => 'Create '.$this->title,
            'timezones' => DateTimeZone::listIdentifiers(),
        ]);
    }

    public function store(BranchRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        Branch::create([
            'name' => $validated['name'],
            'code' => $validated['code'],
            'address' => $validated['address'] ?? null,
            'timezone' => $validated['timezone'],
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'geofence_radius_meters' => (int) ($validated['geofence_radius_meters'] ?? 150),
            'is_active' => $request->boolean('is_active', true),
            'user_id' => auth()->id(),
        ]);

        flash('Branch created successfully')->success();

        return redirect()->route($this->routePrefix);
    }

    public function show(string $id): View
    {
        $data = $this->findAuthorizedOrFail($id);
        $data->loadCount('people');

        return view($this->viewPrefix.'.show', [
            'data' => $data,
            'title' => $this->title,
            'table_title' => 'Detail '.$this->title,
        ]);
    }

    public function edit(string $id): View
    {
        $data = $this->findAuthorizedOrFail($id);

        return view($this->viewPrefix.'.edit', [
            'data' => $data,
            'title' => $this->title,
            'table_title' => 'Edit '.$this->title,
            'timezones' => DateTimeZone::listIdentifiers(),
        ]);
    }

    public function update(BranchRequest $request, string $id): RedirectResponse
    {
        $branch = $this->findAuthorizedOrFail($id);
        $validated = $request->validated();

        $branch->update([
            'name' => $validated['name'],
            'code' => $validated['code'],
            'address' => $validated['address'] ?? null,
            'timezone' => $validated['timezone'],
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'geofence_radius_meters' => (int) ($validated['geofence_radius_meters'] ?? 150),
            'is_active' => $request->boolean('is_active', true),
        ]);

        flash('Branch updated successfully')->success();

        return redirect()->route($this->routePrefix);
    }

    public function destroy(string $id): RedirectResponse
    {
        $branch = $this->findAuthorizedOrFail($id);
        $branch->delete();

        flash('Branch deleted successfully')->success();

        return redirect()->route($this->routePrefix);
    }

    protected function findAuthorizedOrFail(string $id): Branch
    {
        $user = auth()->user();

        return Branch::query()
            ->when(! $user?->hasRole('Superadmin'), static function ($query) use ($user): void {
                $query->where('user_id', $user?->id);
            })
            ->findOrFail($id);
    }
}
