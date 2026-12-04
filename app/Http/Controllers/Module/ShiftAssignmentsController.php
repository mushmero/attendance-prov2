<?php

declare(strict_types=1);

namespace App\Http\Controllers\Module;

use App\Http\Controllers\Controller;
use App\Http\Requests\ShiftAssignmentRequest;
use App\Models\Departments;
use App\Models\People;
use App\Models\Shift;
use App\Models\ShiftAssignment;
use App\Models\Units;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ShiftAssignmentsController extends Controller
{
    protected string $viewPrefix = 'modules.shift_assignments';

    protected string $routePrefix = 'shift_assignments';

    protected string $title = 'Shift Assignments';

    public function __construct()
    {
        $this->middleware('autologout');
    }

    public function index(): View
    {
        $data = [];
        $assignments = ShiftAssignment::query()
            ->with(['shift', 'assignable'])
            ->where('user_id', auth()->id())
            ->orderByDesc('effective_from')
            ->get();

        $heads = [
            'Shift',
            'Target Type',
            'Target',
            'Effective From',
            'Effective To',
            ['label' => 'Actions', 'no-export' => true, 'width' => 5],
        ];

        foreach ($assignments as $assignment) {
            $targetName = match ($assignment->assignable_type) {
                People::class => $assignment->assignable?->fullname
                    ? $assignment->assignable->fullname.' ('.$assignment->assignable->people_no.')'
                    : '#'.$assignment->assignable_id,
                Departments::class, Units::class => $assignment->assignable?->name ?? '#'.$assignment->assignable_id,
                default => '#'.$assignment->assignable_id,
            };

            $typeLabel = class_basename((string) $assignment->assignable_type);

            $data[] = [
                e($assignment->shift?->name ?? ''),
                '<span class="badge badge-info">'.e($typeLabel).'</span>',
                e($targetName),
                e($assignment->effective_from?->format('Y-m-d') ?? ''),
                e($assignment->effective_to?->format('Y-m-d') ?? 'Ongoing'),
                $this->renderActionButtons(
                    editUrl: route($this->routePrefix.'.edit', $assignment->id),
                    deleteUrl: route($this->routePrefix.'.delete', $assignment->id),
                    showUrl: route($this->routePrefix.'.show', $assignment->id),
                ),
            ];
        }

        $config = [
            'data' => $data,
            'order' => [[3, 'desc']],
            'columns' => [null, null, null, null, null, null],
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
        return view($this->viewPrefix.'.create', array_merge([
            'title' => $this->title,
            'table_title' => 'Create '.$this->title,
        ], $this->formOptions()));
    }

    public function store(ShiftAssignmentRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $assignment = ShiftAssignment::create([
            'shift_id' => (int) $validated['shift_id'],
            'assignable_type' => $validated['assignable_type'],
            'assignable_id' => (int) $validated['assignable_id'],
            'effective_from' => $validated['effective_from'],
            'effective_to' => $validated['effective_to'] ?? null,
            'user_id' => auth()->id(),
        ]);

        if ($assignment) {
            flash('Shift Assignment created successfully')->success();
        } else {
            flash('Unable to create Shift Assignment')->error();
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

        return view($this->viewPrefix.'.edit', array_merge([
            'data' => $data,
            'title' => $this->title,
            'table_title' => 'Edit '.$this->title,
        ], $this->formOptions((int) $data->shift_id)));
    }

    public function update(ShiftAssignmentRequest $request, string $id): RedirectResponse
    {
        $record = $this->findOwnedOrFail($id);
        $validated = $request->validated();

        $updated = $record->update([
            'shift_id' => (int) $validated['shift_id'],
            'assignable_type' => $validated['assignable_type'],
            'assignable_id' => (int) $validated['assignable_id'],
            'effective_from' => $validated['effective_from'],
            'effective_to' => $validated['effective_to'] ?? null,
        ]);

        if ($updated) {
            flash('Shift Assignment updated successfully')->success();
        } else {
            flash('Unable to update Shift Assignment')->error();
        }

        return redirect()->route($this->routePrefix);
    }

    public function destroy(string $id): RedirectResponse
    {
        $record = $this->findOwnedOrFail($id);
        $record->delete();

        flash('Shift Assignment deleted successfully')->success();

        return redirect()->route($this->routePrefix);
    }

    protected function findOwnedOrFail(string $id): ShiftAssignment
    {
        return ShiftAssignment::query()
            ->with(['shift', 'assignable'])
            ->where('user_id', auth()->id())
            ->findOrFail($id);
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(?int $includeShiftId = null): array
    {
        $userId = auth()->id();

        return [
            'shifts' => Shift::query()
                ->where('user_id', $userId)
                ->where(static function ($query) use ($includeShiftId): void {
                    $query->where('is_active', true);
                    if ($includeShiftId !== null) {
                        $query->orWhere('id', $includeShiftId);
                    }
                })
                ->orderBy('name')
                ->get(),
            'people' => People::query()->where('user_id', $userId)->orderBy('fullname')->get(),
            'departments' => Departments::query()->where('user_id', $userId)->orderBy('name')->get(),
            'units' => Units::query()->where('user_id', $userId)->orderBy('name')->get(),
        ];
    }
}
