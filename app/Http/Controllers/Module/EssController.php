<?php

declare(strict_types=1);

namespace App\Http\Controllers\Module;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceRegularization;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\People;
use App\Services\LeaveService;
use App\Services\RegularizationService;
use App\Services\ShiftResolverService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EssController extends Controller
{
    public function __construct(
        private readonly LeaveService $leaveService,
        private readonly RegularizationService $regularizationService,
        private readonly ShiftResolverService $shiftResolver,
    ) {
        $this->middleware('autologout');
    }

    public function attendance(): View
    {
        $person = $this->resolveLinkedPerson();

        $attendances = $person !== null
            ? Attendance::query()
                ->with('shift')
                ->where('people_no', $person->people_no)
                ->orderByDesc('clock_in')
                ->orderByDesc('id')
                ->limit(60)
                ->get()
            : collect();

        $currentShift = $person !== null
            ? $this->shiftResolver->resolveForPerson($person, Carbon::now())
            : null;

        return view('modules.ess.attendance', [
            'title' => 'My Attendance',
            'table_title' => 'My Attendance',
            'person' => $person,
            'attendances' => $attendances,
            'currentShift' => $currentShift,
        ]);
    }

    public function leaves(): View
    {
        $person = $this->resolveLinkedPerson();

        $leaveRequests = $person !== null
            ? LeaveRequest::query()
                ->with(['leaveType', 'reviewer'])
                ->where('people_id', $person->id)
                ->orderByDesc('created_at')
                ->get()
            : collect();

        $leaveBalances = $person !== null
            ? LeaveBalance::query()
                ->with('leaveType')
                ->where('people_id', $person->id)
                ->where('year', (int) Carbon::now()->year)
                ->get()
            : collect();

        $leaveTypes = $person !== null
            ? LeaveType::query()
                ->where('is_active', true)
                ->when($person->user_id !== null, static function ($query) use ($person): void {
                    $query->where('user_id', $person->user_id);
                })
                ->orderBy('name')
                ->get()
            : collect();

        return view('modules.ess.leaves', [
            'title' => 'My Leaves',
            'table_title' => 'My Leaves',
            'person' => $person,
            'leaveRequests' => $leaveRequests,
            'leaveBalances' => $leaveBalances,
            'leaveTypes' => $leaveTypes,
        ]);
    }

    public function storeLeave(Request $request): RedirectResponse
    {
        $person = $this->resolveLinkedPerson();
        abort_if($person === null, 403, 'No staff profile linked to this account.');
        abort_if(! $person->isActiveForClock(), 403, 'Staff account is not active.');

        $validated = $request->validate([
            'leave_type_id' => ['required', 'integer', 'exists:leave_types,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'half_day' => ['required', 'string', Rule::in(['none', 'am', 'pm'])],
            'reason' => ['required', 'string', 'max:2000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $leaveType = LeaveType::query()
            ->where('is_active', true)
            ->when($person->user_id !== null, static function ($query) use ($person): void {
                $query->where('user_id', $person->user_id);
            })
            ->findOrFail((int) $validated['leave_type_id']);

        if ($leaveType->requires_attachment && ! $request->hasFile('attachment')) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['attachment' => 'An attachment is required for this leave type.']);
        }

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = Storage::disk('local')->putFile('private/leave_attachments', $request->file('attachment'));
        }

        try {
            $this->leaveService->submit(
                person: $person,
                leaveType: $leaveType,
                startDate: Carbon::parse((string) $validated['start_date']),
                endDate: Carbon::parse((string) $validated['end_date']),
                halfDay: (string) $validated['half_day'],
                reason: (string) $validated['reason'],
                attachmentPath: $attachmentPath ?: null,
                userId: (int) auth()->id(),
            );
        } catch (DomainException $e) {
            if ($attachmentPath !== null && Storage::disk('local')->exists($attachmentPath)) {
                Storage::disk('local')->delete($attachmentPath);
            }

            flash($e->getMessage())->error();

            return redirect()->back()->withInput();
        }

        flash('Leave request submitted successfully')->success();

        return redirect()->route('ess.leaves');
    }

    public function regularizations(): View
    {
        $person = $this->resolveLinkedPerson();

        $regularizations = $person !== null
            ? AttendanceRegularization::query()
                ->with(['attendance', 'reviewer'])
                ->where('people_id', $person->id)
                ->orderByDesc('created_at')
                ->get()
            : collect();

        $attendances = $person !== null
            ? Attendance::query()
                ->where('people_no', $person->people_no)
                ->orderByDesc('id')
                ->limit(60)
                ->get()
            : collect();

        return view('modules.ess.regularizations', [
            'title' => 'My Regularizations',
            'table_title' => 'My Regularizations',
            'person' => $person,
            'regularizations' => $regularizations,
            'attendances' => $attendances,
        ]);
    }

    public function storeRegularization(Request $request): RedirectResponse
    {
        $person = $this->resolveLinkedPerson();
        abort_if($person === null, 403, 'No staff profile linked to this account.');
        abort_if(! $person->isActiveForClock(), 403, 'Staff account is not active.');

        $validated = $request->validate([
            'attendance_id' => ['nullable', 'integer', 'exists:module_attendances,id'],
            'target_date' => ['required', 'date'],
            'requested_clock_in' => ['nullable', 'date', 'required_without:requested_clock_out'],
            'requested_clock_out' => [
                'nullable',
                'date',
                'required_without:requested_clock_in',
                Rule::when($request->filled('requested_clock_in'), ['after:requested_clock_in']),
            ],
            'reason' => ['required', 'string', 'max:2000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $attendance = null;
        if (! empty($validated['attendance_id'])) {
            $attendance = Attendance::query()
                ->where('people_no', $person->people_no)
                ->findOrFail((int) $validated['attendance_id']);
        }

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = Storage::disk('local')->putFile('private/regularization_attachments', $request->file('attachment'));
        }

        try {
            $this->regularizationService->submit(
                person: $person,
                targetDate: Carbon::parse((string) $validated['target_date']),
                requestedClockIn: ! empty($validated['requested_clock_in']) ? Carbon::parse((string) $validated['requested_clock_in']) : null,
                requestedClockOut: ! empty($validated['requested_clock_out']) ? Carbon::parse((string) $validated['requested_clock_out']) : null,
                reason: (string) $validated['reason'],
                attendance: $attendance,
                attachmentPath: $attachmentPath ?: null,
                userId: (int) auth()->id(),
            );
        } catch (DomainException $e) {
            if ($attachmentPath !== null && Storage::disk('local')->exists($attachmentPath)) {
                Storage::disk('local')->delete($attachmentPath);
            }

            flash($e->getMessage())->error();

            return redirect()->back()->withInput();
        }

        flash('Regularization request submitted successfully')->success();

        return redirect()->route('ess.regularizations');
    }

    private function resolveLinkedPerson(): ?People
    {
        return People::query()
            ->with(['branch', 'department', 'unit', 'supervisor'])
            ->where('account_user_id', auth()->id())
            ->first();
    }
}
