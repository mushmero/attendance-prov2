<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Attendance;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\People;
use App\Models\User;
use App\Notifications\WorkflowStatusNotification;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class LeaveService
{
    public function __construct(
        private readonly ShiftResolverService $shiftResolver,
        private readonly TimeCalculationService $timeCalculation,
    ) {}

    /**
     * Calculate total leave days for a date range and optional half-day flag.
     */
    public function calculateTotalDays(Carbon $startDate, Carbon $endDate, string $halfDay = 'none'): float
    {
        $start = $startDate->copy()->startOfDay();
        $end = $endDate->copy()->startOfDay();

        if ($end->lt($start)) {
            throw new DomainException('End date cannot be earlier than start date.');
        }

        if ($halfDay !== 'none') {
            if (! $start->isSameDay($end)) {
                throw new DomainException('Half-day leave is only valid for single-day requests.');
            }

            return 0.5;
        }

        return (float) ($start->diffInDays($end) + 1);
    }

    /**
     * Check whether a person already has a pending or approved leave overlapping the range.
     */
    public function hasOverlappingRequest(
        int $peopleId,
        Carbon $startDate,
        Carbon $endDate,
        ?int $ignoreRequestId = null,
    ): bool {
        return LeaveRequest::query()
            ->where('people_id', $peopleId)
            ->whereIn('status', [LeaveRequest::STATUS_PENDING, LeaveRequest::STATUS_APPROVED])
            ->when($ignoreRequestId !== null, static function ($query) use ($ignoreRequestId): void {
                $query->where('id', '!=', $ignoreRequestId);
            })
            ->whereDate('start_date', '<=', $endDate->toDateString())
            ->whereDate('end_date', '>=', $startDate->toDateString())
            ->exists();
    }

    /**
     * Get or initialize a LeaveBalance row for a person, leave type, and year.
     */
    public function getOrCreateBalance(People $person, LeaveType $leaveType, int $year): LeaveBalance
    {
        return LeaveBalance::firstOrCreate(
            [
                'people_id' => $person->id,
                'leave_type_id' => $leaveType->id,
                'year' => $year,
            ],
            [
                'entitled_days' => (float) $leaveType->default_days_per_year,
                'used_days' => 0.0,
                'user_id' => $person->user_id,
            ]
        );
    }

    /**
     * Submit a new leave request after checking overlaps and available balance.
     */
    public function submit(
        People $person,
        LeaveType $leaveType,
        Carbon $startDate,
        Carbon $endDate,
        string $halfDay,
        string $reason,
        ?string $attachmentPath = null,
        ?int $userId = null,
    ): LeaveRequest {
        $totalDays = $this->calculateTotalDays($startDate, $endDate, $halfDay);

        if ($this->hasOverlappingRequest($person->id, $startDate, $endDate)) {
            throw new DomainException('An overlapping pending or approved leave request already exists for this period.');
        }

        $balance = $this->getOrCreateBalance($person, $leaveType, (int) $startDate->year);

        if ($balance->remainingDays() < $totalDays) {
            throw new DomainException('Insufficient leave balance for the selected leave type.');
        }

        $leaveRequest = LeaveRequest::create([
            'people_id' => $person->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
            'half_day' => $halfDay,
            'total_days' => $totalDays,
            'reason' => $reason,
            'attachment_path' => $attachmentPath,
            'status' => LeaveRequest::STATUS_PENDING,
            'user_id' => $userId ?? $person->user_id,
        ]);

        $person->loadMissing(['supervisor.accountUser', 'user']);
        $reviewerRecipient = $person->supervisor?->accountUser ?? $person->user;
        $this->notifyWorkflow($reviewerRecipient, new WorkflowStatusNotification(
            workflowType: 'leave',
            recordId: (int) $leaveRequest->id,
            status: 'submitted',
            employeeName: (string) $person->fullname,
            summary: "{$leaveType->name}: {$startDate->toDateString()} to {$endDate->toDateString()} ({$totalDays} day(s))",
            actionUrl: route('leave_requests.show', $leaveRequest->id),
        ));

        return $leaveRequest;
    }

    /**
     * Atomically approve a pending leave request, deduct leave balance, and sync attendance rows.
     */
    public function approve(LeaveRequest $leaveRequest, User $reviewer, ?string $notes = null): LeaveRequest
    {
        $approved = DB::transaction(function () use ($leaveRequest, $reviewer, $notes): LeaveRequest {
            /** @var LeaveRequest $lockedRequest */
            $lockedRequest = LeaveRequest::query()
                ->with(['person', 'leaveType'])
                ->lockForUpdate()
                ->findOrFail($leaveRequest->id);

            if ($lockedRequest->status !== LeaveRequest::STATUS_PENDING) {
                throw new DomainException('Only pending leave requests can be approved.');
            }

            $person = $lockedRequest->person;
            $leaveType = $lockedRequest->leaveType;

            $hasApprovedOverlap = LeaveRequest::query()
                ->where('people_id', $person->id)
                ->where('id', '!=', $lockedRequest->id)
                ->where('status', LeaveRequest::STATUS_APPROVED)
                ->whereDate('start_date', '<=', $lockedRequest->end_date->toDateString())
                ->whereDate('end_date', '>=', $lockedRequest->start_date->toDateString())
                ->exists();

            if ($hasApprovedOverlap) {
                throw new DomainException('An overlapping approved leave request already exists.');
            }

            $year = (int) $lockedRequest->start_date->year;

            $balance = $this->getOrCreateBalance($person, $leaveType, $year);

            /** @var LeaveBalance $lockedBalance */
            $lockedBalance = LeaveBalance::query()->lockForUpdate()->findOrFail($balance->id);

            if ($lockedBalance->remainingDays() < (float) $lockedRequest->total_days) {
                throw new DomainException('Insufficient leave balance to approve this request.');
            }

            $lockedBalance->used_days = round((float) $lockedBalance->used_days + (float) $lockedRequest->total_days, 2);
            $lockedBalance->save();

            $lockedRequest->update([
                'status' => LeaveRequest::STATUS_APPROVED,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => Carbon::now(),
                'review_notes' => $notes,
            ]);

            $this->markAttendanceOnLeave($lockedRequest, $person);

            return $lockedRequest->fresh(['person.accountUser', 'person.user', 'leaveType', 'reviewer']);
        });

        $recipient = $approved->person?->accountUser ?? $approved->person?->user;
        $this->notifyWorkflow($recipient, new WorkflowStatusNotification(
            workflowType: 'leave',
            recordId: (int) $approved->id,
            status: 'approved',
            employeeName: (string) ($approved->person?->fullname ?? 'Staff'),
            summary: "{$approved->leaveType?->name}: {$approved->start_date->toDateString()} to {$approved->end_date->toDateString()}",
            reviewNotes: $notes,
            actionUrl: route('ess.leaves'),
        ));

        return $approved;
    }

    /**
     * Reject a pending leave request.
     */
    public function reject(LeaveRequest $leaveRequest, User $reviewer, ?string $notes = null): LeaveRequest
    {
        $rejected = DB::transaction(function () use ($leaveRequest, $reviewer, $notes): LeaveRequest {
            /** @var LeaveRequest $lockedRequest */
            $lockedRequest = LeaveRequest::query()->lockForUpdate()->findOrFail($leaveRequest->id);

            if ($lockedRequest->status !== LeaveRequest::STATUS_PENDING) {
                throw new DomainException('Only pending leave requests can be rejected.');
            }

            $lockedRequest->update([
                'status' => LeaveRequest::STATUS_REJECTED,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => Carbon::now(),
                'review_notes' => $notes,
            ]);

            return $lockedRequest->fresh(['person.accountUser', 'person.user', 'leaveType', 'reviewer']);
        });

        $recipient = $rejected->person?->accountUser ?? $rejected->person?->user;
        $this->notifyWorkflow($recipient, new WorkflowStatusNotification(
            workflowType: 'leave',
            recordId: (int) $rejected->id,
            status: 'rejected',
            employeeName: (string) ($rejected->person?->fullname ?? 'Staff'),
            summary: "{$rejected->leaveType?->name}: {$rejected->start_date->toDateString()} to {$rejected->end_date->toDateString()}",
            reviewNotes: $notes,
            actionUrl: route('ess.leaves'),
        ));

        return $rejected;
    }

    /**
     * Cancel a pending or approved leave request, restoring used_days if already approved.
     */
    public function cancel(LeaveRequest $leaveRequest, User $actor, ?string $notes = null): LeaveRequest
    {
        return DB::transaction(function () use ($leaveRequest, $actor, $notes): LeaveRequest {
            /** @var LeaveRequest $lockedRequest */
            $lockedRequest = LeaveRequest::query()
                ->with(['person', 'leaveType'])
                ->lockForUpdate()
                ->findOrFail($leaveRequest->id);

            if (! in_array($lockedRequest->status, [LeaveRequest::STATUS_PENDING, LeaveRequest::STATUS_APPROVED], true)) {
                throw new DomainException('Only pending or approved leave requests can be cancelled.');
            }

            $wasApproved = $lockedRequest->status === LeaveRequest::STATUS_APPROVED;

            if ($wasApproved) {
                $year = (int) $lockedRequest->start_date->year;
                $balance = LeaveBalance::query()
                    ->where('people_id', $lockedRequest->people_id)
                    ->where('leave_type_id', $lockedRequest->leave_type_id)
                    ->where('year', $year)
                    ->lockForUpdate()
                    ->first();

                if ($balance !== null) {
                    $balance->used_days = max(0.0, round((float) $balance->used_days - (float) $lockedRequest->total_days, 2));
                    $balance->save();
                }

                $this->clearSyntheticOnLeaveAttendance($lockedRequest, $lockedRequest->person);
            }

            $lockedRequest->update([
                'status' => LeaveRequest::STATUS_CANCELLED,
                'reviewed_by' => $lockedRequest->reviewed_by ?? $actor->id,
                'reviewed_at' => $lockedRequest->reviewed_at ?? Carbon::now(),
                'review_notes' => $notes ?? $lockedRequest->review_notes,
            ]);

            return $lockedRequest->fresh(['person', 'leaveType', 'reviewer']);
        });
    }

    private function markAttendanceOnLeave(LeaveRequest $leaveRequest, People $person): void
    {
        $period = CarbonPeriod::create($leaveRequest->start_date->copy()->startOfDay(), $leaveRequest->end_date->copy()->startOfDay());

        foreach ($period as $date) {
            $dateStr = $date->toDateString();

            $existing = Attendance::query()
                ->where('people_no', $person->people_no)
                ->where(function ($query) use ($dateStr): void {
                    $query->whereDate('clock_in', $dateStr)
                        ->orWhereDate('scheduled_in', $dateStr);
                })
                ->first();

            if ($existing !== null) {
                if ($existing->status === 'Absent') {
                    $existing->update(['status' => 'On Leave']);
                }

                continue;
            }

            $shift = $this->shiftResolver->resolveForPerson($person, $date);
            $scheduledIn = $date->copy()->startOfDay();
            $scheduledOut = null;

            if ($shift !== null) {
                $window = $this->timeCalculation->scheduledWindow($shift, $date);
                $scheduledIn = $window['scheduled_in'];
                $scheduledOut = $window['scheduled_out'];
            }

            Attendance::create([
                'people_no' => $person->people_no,
                'shift_id' => $shift?->id,
                'scheduled_in' => $scheduledIn,
                'scheduled_out' => $scheduledOut,
                'clock_in' => null,
                'clock_out' => null,
                'status' => 'On Leave',
            ]);
        }
    }

    private function clearSyntheticOnLeaveAttendance(LeaveRequest $leaveRequest, People $person): void
    {
        $period = CarbonPeriod::create($leaveRequest->start_date->copy()->startOfDay(), $leaveRequest->end_date->copy()->startOfDay());

        foreach ($period as $date) {
            $dateStr = $date->toDateString();

            Attendance::query()
                ->where('people_no', $person->people_no)
                ->where('status', 'On Leave')
                ->whereNull('clock_in')
                ->whereDate('scheduled_in', $dateStr)
                ->delete();
        }
    }

    private function notifyWorkflow(?User $recipient, WorkflowStatusNotification $notification): void
    {
        if ($recipient === null) {
            return;
        }

        try {
            $recipient->notify($notification);
        } catch (\Throwable $e) {
            Log::warning('Failed to dispatch leave workflow notification.', [
                'recipient_id' => $recipient->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
