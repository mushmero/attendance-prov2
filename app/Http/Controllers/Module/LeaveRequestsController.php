<?php

declare(strict_types=1);

namespace App\Http\Controllers\Module;

use App\Http\Controllers\Controller;
use App\Http\Requests\LeaveRequestFormRequest;
use App\Http\Requests\ReviewDecisionRequest;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\People;
use App\Services\LeaveService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LeaveRequestsController extends Controller
{
    protected string $viewPrefix = 'modules.leave_requests';

    protected string $routePrefix = 'leave_requests';

    protected string $title = 'Leave Requests';

    public function __construct(
        private readonly LeaveService $leaveService,
    ) {
        $this->middleware('autologout');
    }

    public function index(): View
    {
        $data = [];
        $user = auth()->user();
        $managerProfileId = $user?->peopleProfile?->id;

        $requests = LeaveRequest::query()
            ->with(['person', 'leaveType', 'reviewer'])
            ->when(! $user?->hasRole('Superadmin'), static function ($query) use ($user, $managerProfileId): void {
                $query->where(static function ($scoped) use ($user, $managerProfileId): void {
                    $scoped->where('user_id', $user?->id);
                    if ($managerProfileId !== null) {
                        $scoped->orWhereHas('person', static function ($personQuery) use ($managerProfileId): void {
                            $personQuery->where('supervisor_id', $managerProfileId);
                        });
                    }
                });
            })
            ->orderByDesc('created_at')
            ->get();

        $heads = [
            'Staff',
            'Leave Type',
            'Dates',
            'Days',
            'Status',
            'Reviewed By',
            ['label' => 'Actions', 'no-export' => true, 'width' => 5],
        ];

        foreach ($requests as $leaveRequest) {
            $statusBadge = match ($leaveRequest->status) {
                LeaveRequest::STATUS_APPROVED => '<span class="badge badge-success">Approved</span>',
                LeaveRequest::STATUS_REJECTED => '<span class="badge badge-danger">Rejected</span>',
                LeaveRequest::STATUS_CANCELLED => '<span class="badge badge-secondary">Cancelled</span>',
                default => '<span class="badge badge-warning">Pending</span>',
            };

            $dateRange = $leaveRequest->start_date->toDateString() === $leaveRequest->end_date->toDateString()
                ? $leaveRequest->start_date->toDateString()
                : $leaveRequest->start_date->toDateString().' - '.$leaveRequest->end_date->toDateString();

            $halfDayLabel = $leaveRequest->half_day !== 'none'
                ? ' ('.strtoupper($leaveRequest->half_day).')'
                : '';

            $data[] = [
                e($leaveRequest->person->fullname ?? '-'),
                e($leaveRequest->leaveType->name ?? '-'),
                e($dateRange.$halfDayLabel),
                e(number_format((float) $leaveRequest->total_days, 2)),
                $statusBadge,
                e($leaveRequest->reviewer->name ?? '-'),
                $this->renderActionButtons(
                    deleteUrl: route($this->routePrefix.'.delete', $leaveRequest->id),
                    showUrl: route($this->routePrefix.'.show', $leaveRequest->id),
                    disableDelete: $leaveRequest->status !== LeaveRequest::STATUS_PENDING,
                ),
            ];
        }

        $config = [
            'data' => $data,
            'order' => [[2, 'desc']],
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

        $leaveTypes = LeaveType::query()
            ->where('user_id', auth()->id())
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view($this->viewPrefix.'.create', [
            'people' => $people,
            'leaveTypes' => $leaveTypes,
            'title' => $this->title,
            'table_title' => 'Submit Leave Request',
        ]);
    }

    public function store(LeaveRequestFormRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $person = People::query()
            ->where('user_id', auth()->id())
            ->findOrFail($validated['people_id']);

        $leaveType = LeaveType::query()
            ->where('user_id', auth()->id())
            ->where('is_active', true)
            ->findOrFail($validated['leave_type_id']);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = Storage::disk('local')->putFile('private/leave_attachments', $request->file('attachment'));
        }

        try {
            $this->leaveService->submit(
                person: $person,
                leaveType: $leaveType,
                startDate: Carbon::parse($validated['start_date']),
                endDate: Carbon::parse($validated['end_date']),
                halfDay: (string) $validated['half_day'],
                reason: (string) $validated['reason'],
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

        flash('Leave request submitted successfully')->success();

        return redirect()->route($this->routePrefix);
    }

    public function show(string $id): View
    {
        $data = $this->findAuthorizedOrFail($id, 'view');

        return view($this->viewPrefix.'.show', [
            'data' => $data,
            'title' => $this->title,
            'table_title' => 'Detail '.$this->title,
        ]);
    }

    public function approve(ReviewDecisionRequest $request, string $id): RedirectResponse
    {
        $record = $this->findAuthorizedOrFail($id, 'approve');

        try {
            $this->leaveService->approve($record, auth()->user(), $request->validated('review_notes'));
            flash('Leave request approved successfully')->success();
        } catch (DomainException $e) {
            flash($e->getMessage())->error();
        }

        return redirect()->route($this->routePrefix.'.show', $record->id);
    }

    public function reject(ReviewDecisionRequest $request, string $id): RedirectResponse
    {
        $record = $this->findAuthorizedOrFail($id, 'reject');

        try {
            $this->leaveService->reject($record, auth()->user(), $request->validated('review_notes'));
            flash('Leave request rejected')->success();
        } catch (DomainException $e) {
            flash($e->getMessage())->error();
        }

        return redirect()->route($this->routePrefix.'.show', $record->id);
    }

    public function cancel(ReviewDecisionRequest $request, string $id): RedirectResponse
    {
        $record = $this->findAuthorizedOrFail($id, 'cancel');

        try {
            $this->leaveService->cancel($record, auth()->user(), $request->validated('review_notes'));
            flash('Leave request cancelled')->success();
        } catch (DomainException $e) {
            flash($e->getMessage())->error();
        }

        return redirect()->route($this->routePrefix.'.show', $record->id);
    }

    public function destroy(string $id): RedirectResponse
    {
        $record = $this->findAuthorizedOrFail($id, 'delete');

        if ($record->status !== LeaveRequest::STATUS_PENDING) {
            flash('Only pending leave requests can be deleted')->error();

            return redirect()->route($this->routePrefix);
        }

        if ($record->attachment_path !== null && Storage::disk('local')->exists($record->attachment_path)) {
            Storage::disk('local')->delete($record->attachment_path);
        }

        $record->delete();
        flash('Leave request deleted successfully')->success();

        return redirect()->route($this->routePrefix);
    }

    public function downloadAttachment(string $id): StreamedResponse
    {
        $record = $this->findAuthorizedOrFail($id, 'view');

        if (empty($record->attachment_path) || ! Storage::disk('local')->exists($record->attachment_path)) {
            abort(404);
        }

        return Storage::disk('local')->download($record->attachment_path);
    }

    protected function findAuthorizedOrFail(string $id, string $ability = 'view'): LeaveRequest
    {
        $record = LeaveRequest::query()
            ->with(['person', 'leaveType', 'reviewer'])
            ->findOrFail($id);

        abort_unless(Gate::allows($ability, $record), 404);

        return $record;
    }
}
