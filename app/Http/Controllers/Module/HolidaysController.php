<?php

declare(strict_types=1);

namespace App\Http\Controllers\Module;

use App\Http\Controllers\Controller;
use App\Http\Requests\HolidayRequest;
use App\Models\Holiday;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class HolidaysController extends Controller
{
    protected string $viewPrefix = 'modules.holidays';

    protected string $routePrefix = 'holidays';

    protected string $title = 'Holidays';

    public function __construct()
    {
        $this->middleware('autologout');
    }

    public function index(): View
    {
        $data = [];
        $holidays = Holiday::query()
            ->where('user_id', auth()->id())
            ->orderBy('holiday_date')
            ->get();

        $heads = [
            'Date',
            'Name',
            'Country',
            'State',
            'Recurring',
            'Paid',
            ['label' => 'Actions', 'no-export' => true, 'width' => 5],
        ];

        foreach ($holidays as $holiday) {
            $data[] = [
                e($holiday->holiday_date?->format('Y-m-d') ?? ''),
                e($holiday->name),
                e($holiday->country_code ?: 'All'),
                e($holiday->state ?: 'All'),
                $holiday->is_recurring
                    ? '<span class="badge badge-info">Yes</span>'
                    : '<span class="badge badge-secondary">No</span>',
                $holiday->is_paid
                    ? '<span class="badge badge-success">Paid</span>'
                    : '<span class="badge badge-warning">Unpaid</span>',
                $this->renderActionButtons(
                    editUrl: route($this->routePrefix.'.edit', $holiday->id),
                    deleteUrl: route($this->routePrefix.'.delete', $holiday->id),
                    showUrl: route($this->routePrefix.'.show', $holiday->id),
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

    public function store(HolidayRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $holiday = Holiday::create([
            'name' => $validated['name'],
            'holiday_date' => $validated['holiday_date'],
            'country_code' => isset($validated['country_code']) && trim((string) $validated['country_code']) !== ''
                ? strtoupper(trim((string) $validated['country_code']))
                : null,
            'state' => isset($validated['state']) && trim((string) $validated['state']) !== ''
                ? trim((string) $validated['state'])
                : null,
            'is_recurring' => $request->boolean('is_recurring'),
            'is_paid' => $request->boolean('is_paid'),
            'user_id' => auth()->id(),
        ]);

        if ($holiday) {
            flash('Holiday created successfully')->success();
        } else {
            flash('Unable to create Holiday')->error();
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

    public function update(HolidayRequest $request, string $id): RedirectResponse
    {
        $record = $this->findOwnedOrFail($id);
        $validated = $request->validated();

        $updated = $record->update([
            'name' => $validated['name'],
            'holiday_date' => $validated['holiday_date'],
            'country_code' => isset($validated['country_code']) && trim((string) $validated['country_code']) !== ''
                ? strtoupper(trim((string) $validated['country_code']))
                : null,
            'state' => isset($validated['state']) && trim((string) $validated['state']) !== ''
                ? trim((string) $validated['state'])
                : null,
            'is_recurring' => $request->boolean('is_recurring'),
            'is_paid' => $request->boolean('is_paid'),
        ]);

        if ($updated) {
            flash('Holiday updated successfully')->success();
        } else {
            flash('Unable to update Holiday')->error();
        }

        return redirect()->route($this->routePrefix);
    }

    public function destroy(string $id): RedirectResponse
    {
        $record = $this->findOwnedOrFail($id);
        $record->delete();

        flash('Holiday deleted successfully')->success();

        return redirect()->route($this->routePrefix);
    }

    protected function findOwnedOrFail(string $id): Holiday
    {
        return Holiday::query()
            ->where('user_id', auth()->id())
            ->findOrFail($id);
    }
}
