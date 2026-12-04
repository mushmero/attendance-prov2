<?php

declare(strict_types=1);

namespace App\Http\Controllers\Module;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegularizationRequest;
use App\Http\Requests\ReviewDecisionRequest;
use App\Models\Attendance;
use App\Models\AttendanceRegularization;
use App\Models\People;
use App\Services\RegularizationService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceRegularizationsController extends Controller
{
    protected string $viewPrefix = 'modules.regularizations';

    protected string $routePrefix = 'regularizations';

    protected string $title = 'Regularizations';

    public function __construct(
        private readonly RegularizationService $regularizationService,
    ) {
        $this->middleware('autologout');
    }

    public function index(): View
    {
        $data = [];
        $regularizations = AttendanceRegularization::query()
            ->with(['person', 'attendance', 'reviewer'])
            ->where('user_id', auth()->id())
            ->orderByDesc('created_at')
            ->get();

        $heads = [
            'Staff',
            'Target Date',
            'Requested In',
            'Requested Out',
            'Status',
            'Reviewed By',
            ['label' => 'Actions', 'no-export' => true, 'width' => 5],
        ];

        foreach ($regularizations as $reg) {
            $statusBadge = match ($reg->status) {
                AttendanceRegularization::STATUS_APPROVED => '<span class="badge badge-success">Approved</span>',
                AttendanceRegularization::STATUS_REJECTED => '<span class="badge badge-danger">Rejected</span>',
                default => '<span class="badge badge-warning">Pending</span>',
            };

            $data[] = [
                e($reg->person->fullname ?? '-'),
                e($reg->target_date->toDateString()),
                e($reg->requested_clock_in?->format('Y-m-d H:i') ?? '-'),
                e($reg->requested_clock_out?->format('Y-m-d H:i') ?? '-'),
                $statusBadge,
                e($reg->reviewer->name ?? '-'),
                $this->renderActionButtons(
                    deleteUrl: route($this->routePrefix.'.delete', $reg->id),
                    showUrl: route($this->routePrefix.'.show', $reg->id),
                    disableDelete: $reg->status !== AttendanceRegularization::STATUS_PENDING,
                ),
            ];
        }

        $config = [
            'data' => $data,
            'order' => [[1, 'desc']],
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
        $people = People::query()
            ->where('user_id', auth()->id())
            ->orderBy('fullname')
            ->get();

        $peopleNos = $people->pluck('people_no')->all();
        $attendances = empty($peopleNos)
            ? collect()
            : Attendance::query()
                ->whereIn('people_no', $peopleNos)
                ->orderByDesc('id')
                ->limit(100)
                ->get();

        return view($this->viewPrefix.'.create', [
            'people' => $people,
            'attendances' => $attendances,
            'title' => $this->title,
            'table_title' => 'Submit Attendance Regularization',
        ]);
    }

    public function store(RegularizationRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $person = People::query()
            ->where('user_id', auth()->id())
            ->findOrFail($validated['people_id']);

        $attendance = null;
        if (! empty($validated['attendance_id'])) {
            $attendance = Attendance::query()
                ->where('people_no', $person->people_no)
                ->findOrFail($validated['attendance_id']);
        }

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = Storage::disk('local')->putFile('private/regularization_attachments', $request->file('attachment'));
        }

        try {
            $this->regularizationService->submit(
                person: $person,
                targetDate: Carbon::parse($validated['target_date']),
                requestedClockIn: ! empty($validated['requested_clock_in']) ? Carbon::parse($validated['requested_clock_in']) : null,
                requestedClockOut: ! empty($validated['requested_clock_out']) ? Carbon::parse($validated['requested_clock_out']) : null,
                reason: (string) $validated['reason'],
                attendance: $attendance,
                attachmentPath: $attachmentPath ?: null,
                userId: auth()->id(),
            );
        } catch (DomainException $e) {
            if ($attachmentPath !== null && Storage::disk('local')->exists($attachmentPath)) {
                Storage::disk('local')->delete($attachmentPath);
            }

            flash($e->getMessage())->error();

            return redirect()->back()->withInput();
        }

        flash('Regularization request submitted successfully')->success();

        return redirect()->route($this->routePrefix);
    }

    public function show(string $id): View
    {
        $data = AttendanceRegularization::query()
            ->with(['person', 'attendance', 'reviewer'])
            ->where('user_id', auth()->id())
            ->findOrFail($id);

        return view($this->viewPrefix.'.show', [
            'data' => $data,
            'title' => $this->title,
            'table_title' => 'Detail '.$this->title,
        ]);
    }

    public function approve(ReviewDecisionRequest $request, string $id): RedirectResponse
    {
        $record = $this->findOwnedOrFail($id);

        try {
            $this->regularizationService->approve($record, auth()->user(), $request->validated('review_notes'));
            flash('Regularization approved and attendance recalculated')->success();
        } catch (DomainException $e) {
            flash($e->getMessage())->error();
        }

        return redirect()->route($this->routePrefix.'.show', $record->id);
    }

    public function reject(ReviewDecisionRequest $request, string $id): RedirectResponse
    {
        $record = $this->findOwnedOrFail($id);

        try {
            $this->regularizationService->reject($record, auth()->user(), $request->validated('review_notes'));
            flash('Regularization rejected')->success();
        } catch (DomainException $e) {
            flash($e->getMessage())->error();
        }

        return redirect()->route($this->routePrefix.'.show', $record->id);
    }

    public function destroy(string $id): RedirectResponse
    {
        $record = $this->findOwnedOrFail($id);

        if ($record->status !== AttendanceRegularization::STATUS_PENDING) {
            flash('Only pending regularizations can be deleted')->error();

            return redirect()->route($this->routePrefix);
        }

        if ($record->attachment_path !== null && Storage::disk('local')->exists($record->attachment_path)) {
            Storage::disk('local')->delete($record->attachment_path);
        }

        $record->delete();
        flash('Regularization deleted successfully')->success();

        return redirect()->route($this->routePrefix);
    }

    public function downloadAttachment(string $id): StreamedResponse
    {
        $record = $this->findOwnedOrFail($id);

        if (empty($record->attachment_path) || ! Storage::disk('local')->exists($record->attachment_path)) {
            abort(404);
        }

        return Storage::disk('local')->download($record->attachment_path);
    }

    protected function findOwnedOrFail(string $id): AttendanceRegularization
    {
        return AttendanceRegularization::query()
            ->where('user_id', auth()->id())
            ->findOrFail($id);
    }
}
