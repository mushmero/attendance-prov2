<?php

declare(strict_types=1);

namespace App\Http\Controllers\Module;

use App\Http\Controllers\Controller;
use App\Http\Requests\ShiftRequest;
use App\Models\Shift;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ShiftsController extends Controller
{
    protected string $viewPrefix = 'modules.shifts';

    protected string $routePrefix = 'shifts';

    protected string $title = 'Shifts';

    public function __construct()
    {
        $this->middleware('autologout');
    }

    public function index(): View
    {
        $data = [];
        $shifts = Shift::query()
            ->where('user_id', auth()->id())
            ->orderBy('name')
            ->get();

        $heads = [
            'Code',
            'Name',
            'Schedule',
            'Grace (In/Out)',
            'Break',
            'OT Threshold',
            'Status',
            ['label' => 'Actions', 'no-export' => true, 'width' => 5],
        ];

        foreach ($shifts as $shift) {
            $overnightBadge = $shift->is_overnight
                ? ' <span class="badge badge-info">Overnight</span>'
                : '';

            $statusBadge = $shift->is_active
                ? '<span class="badge badge-success">Active</span>'
                : '<span class="badge badge-secondary">Inactive</span>';

            $data[] = [
                e($shift->code),
                e($shift->name),
                e(substr((string) $shift->start_time, 0, 5).' - '.substr((string) $shift->end_time, 0, 5)).$overnightBadge,
                e($shift->grace_minutes.'m / '.$shift->early_leave_grace_minutes.'m'),
                e($shift->break_minutes.'m'),
                e($shift->overtime_threshold_minutes.'m'),
                $statusBadge,
                $this->renderActionButtons(
                    editUrl: route($this->routePrefix.'.edit', $shift->id),
                    deleteUrl: route($this->routePrefix.'.delete', $shift->id),
                    showUrl: route($this->routePrefix.'.show', $shift->id),
                ),
            ];
        }

        $config = [
            'data' => $data,
            'order' => [[0, 'asc']],
            'columns' => [null, null, null, null, null, null, null, null],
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
        ]);
    }

    public function store(ShiftRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $shift = Shift::create([
            'name' => $validated['name'],
            'code' => strtoupper(trim($validated['code'])),
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'is_overnight' => $request->boolean('is_overnight'),
            'grace_minutes' => (int) $validated['grace_minutes'],
            'early_leave_grace_minutes' => (int) $validated['early_leave_grace_minutes'],
            'break_minutes' => (int) $validated['break_minutes'],
            'overtime_threshold_minutes' => (int) $validated['overtime_threshold_minutes'],
            'work_days' => array_values(array_map('intval', $validated['work_days'])),
            'is_active' => $request->boolean('is_active'),
            'user_id' => auth()->id(),
        ]);

        if ($shift) {
            flash('Shift created successfully')->success();
        } else {
            flash('Unable to create Shift')->error();
        }

        return redirect()->route($this->routePrefix);
    }

    public function show(string $id): View
    {
        $data = $this->findOwnedOrFail($id);

        return view($this->viewPrefix.'.show', [
            'data' => $data,
            'title' => $this->title,
            'table_title' => 'Detail '.$this->title,
        ]);
    }

    public function edit(string $id): View
    {
        $data = $this->findOwnedOrFail($id);

        return view($this->viewPrefix.'.edit', [
            'data' => $data,
            'title' => $this->title,
            'table_title' => 'Edit '.$this->title,
        ]);
    }

    public function update(ShiftRequest $request, string $id): RedirectResponse
    {
        $record = $this->findOwnedOrFail($id);
        $validated = $request->validated();

        $updated = $record->update([
            'name' => $validated['name'],
            'code' => strtoupper(trim($validated['code'])),
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'is_overnight' => $request->boolean('is_overnight'),
            'grace_minutes' => (int) $validated['grace_minutes'],
            'early_leave_grace_minutes' => (int) $validated['early_leave_grace_minutes'],
            'break_minutes' => (int) $validated['break_minutes'],
            'overtime_threshold_minutes' => (int) $validated['overtime_threshold_minutes'],
            'work_days' => array_values(array_map('intval', $validated['work_days'])),
            'is_active' => $request->boolean('is_active'),
        ]);

        if ($updated) {
            flash('Shift updated successfully')->success();
        } else {
            flash('Unable to update Shift')->error();
        }

        return redirect()->route($this->routePrefix);
    }

    public function destroy(string $id): RedirectResponse
    {
        $record = $this->findOwnedOrFail($id);
        $record->delete();

        flash('Shift deleted successfully')->success();

        return redirect()->route($this->routePrefix);
    }

    protected function findOwnedOrFail(string $id): Shift
    {
        return Shift::query()
            ->where('user_id', auth()->id())
            ->findOrFail($id);
    }
}
