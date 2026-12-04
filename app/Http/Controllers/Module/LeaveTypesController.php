<?php

declare(strict_types=1);

namespace App\Http\Controllers\Module;

use App\Http\Controllers\Controller;
use App\Http\Requests\LeaveTypeRequest;
use App\Models\LeaveType;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LeaveTypesController extends Controller
{
    protected string $viewPrefix = 'modules.leave_types';

    protected string $routePrefix = 'leave_types';

    protected string $title = 'Leave Types';

    public function __construct()
    {
        $this->middleware('autologout');
    }

    public function index(): View
    {
        $data = [];
        $leaveTypes = LeaveType::query()
            ->where('user_id', auth()->id())
            ->orderBy('name')
            ->get();

        $heads = [
            'Code',
            'Name',
            'Days / Year',
            'Paid',
            'Attachment',
            'Status',
            ['label' => 'Actions', 'no-export' => true, 'width' => 5],
        ];

        foreach ($leaveTypes as $leaveType) {
            $paidBadge = $leaveType->is_paid
                ? '<span class="badge badge-success">Paid</span>'
                : '<span class="badge badge-secondary">Unpaid</span>';

            $attachmentBadge = $leaveType->requires_attachment
                ? '<span class="badge badge-warning">Required</span>'
                : '<span class="badge badge-light">Optional</span>';

            $statusBadge = $leaveType->is_active
                ? '<span class="badge badge-success">Active</span>'
                : '<span class="badge badge-secondary">Inactive</span>';

            $data[] = [
                e($leaveType->code),
                e($leaveType->name),
                e(number_format((float) $leaveType->default_days_per_year, 2)),
                $paidBadge,
                $attachmentBadge,
                $statusBadge,
                $this->renderActionButtons(
                    editUrl: route($this->routePrefix.'.edit', $leaveType->id),
                    deleteUrl: route($this->routePrefix.'.delete', $leaveType->id),
                    showUrl: route($this->routePrefix.'.show', $leaveType->id),
                ),
            ];
        }

        $config = [
            'data' => $data,
            'order' => [[0, 'asc']],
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
        ]);
    }

    public function store(LeaveTypeRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $leaveType = LeaveType::create([
            'name' => $validated['name'],
            'code' => strtoupper(trim($validated['code'])),
            'default_days_per_year' => (float) $validated['default_days_per_year'],
            'is_paid' => $request->boolean('is_paid'),
            'requires_attachment' => $request->boolean('requires_attachment'),
            'is_active' => $request->boolean('is_active'),
            'user_id' => auth()->id(),
        ]);

        if ($leaveType) {
            flash('Leave Type created successfully')->success();
        } else {
            flash('Unable to create Leave Type')->error();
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

    public function update(LeaveTypeRequest $request, string $id): RedirectResponse
    {
        $record = $this->findOwnedOrFail($id);
        $validated = $request->validated();

        $updated = $record->update([
            'name' => $validated['name'],
            'code' => strtoupper(trim($validated['code'])),
            'default_days_per_year' => (float) $validated['default_days_per_year'],
            'is_paid' => $request->boolean('is_paid'),
            'requires_attachment' => $request->boolean('requires_attachment'),
            'is_active' => $request->boolean('is_active'),
        ]);

        if ($updated) {
            flash('Leave Type updated successfully')->success();
        } else {
            flash('Unable to update Leave Type')->error();
        }

        return redirect()->route($this->routePrefix);
    }

    public function destroy(string $id): RedirectResponse
    {
        $record = $this->findOwnedOrFail($id);
        $record->delete();

        flash('Leave Type deleted successfully')->success();

        return redirect()->route($this->routePrefix);
    }

    protected function findOwnedOrFail(string $id): LeaveType
    {
        return LeaveType::query()
            ->where('user_id', auth()->id())
            ->findOrFail($id);
    }
}
