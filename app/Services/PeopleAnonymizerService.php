<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\People;
use App\Models\PeopleCredential;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PeopleAnonymizerService
{
    /**
     * Anonymize a staff member's PII while preserving anonymized attendance/payroll aggregates.
     */
    public function anonymize(People $person, User $actor): People
    {
        return DB::transaction(function () use ($person, $actor): People {
            /** @var People $locked */
            $locked = People::query()->with('accountUser')->lockForUpdate()->findOrFail($person->id);
            $accountUser = $locked->accountUser;

            ActivityLog::query()
                ->where('subject_type', People::class)
                ->where('subject_id', $locked->id)
                ->delete();

            $locked->disableLogging();
            $locked->update([
                'fullname' => 'Former Staff #'.$locked->id,
                'gender' => null,
                'address' => null,
                'city' => null,
                'postal_code' => null,
                'state' => null,
                'country' => null,
                'employment_status' => People::STATUS_RESIGNED,
                'account_user_id' => null,
            ]);
            $locked->enableLogging();

            $accountUser?->tokens()->delete();

            PeopleCredential::query()
                ->where('people_id', $locked->id)
                ->where('is_active', true)
                ->update([
                    'is_active' => false,
                    'revoked_at' => Carbon::now(),
                ]);

            activity('Compliance')
                ->causedBy($actor)
                ->performedOn($locked)
                ->withProperties([
                    'people_id' => $locked->id,
                    'people_no' => $locked->people_no,
                ])
                ->log('Anonymized staff personal data (PDPA/GDPR)');

            return $locked->fresh();
        });
    }

    /**
     * Build a structured PDPA/GDPR data-subject export for a staff member.
     *
     * @return array<string, mixed>
     */
    public function exportPersonalData(People $person): array
    {
        $person->loadMissing([
            'branch',
            'department',
            'unit',
            'level',
            'credentials',
            'attendance',
            'leaveRequests.leaveType',
            'leaveBalances.leaveType',
            'regularizations',
        ]);

        return [
            'exported_at' => Carbon::now()->toIso8601String(),
            'profile' => [
                'id' => $person->id,
                'people_no' => $person->people_no,
                'fullname' => $person->fullname,
                'gender' => $person->gender,
                'address' => $person->address,
                'city' => $person->city,
                'postal_code' => $person->postal_code,
                'state' => $person->state,
                'country' => $person->country,
                'employment_status' => $person->employment_status,
                'joined_at' => $person->joined_at?->toDateString(),
                'branch' => $person->branch?->name,
                'department' => $person->department?->name,
                'unit' => $person->unit?->name,
                'level' => $person->level?->name,
            ],
            'credentials' => $person->credentials->map(static fn (PeopleCredential $cred): array => [
                'id' => $cred->id,
                'credential_type' => $cred->credential_type,
                'label' => $cred->label,
                'is_active' => (bool) $cred->is_active,
                'revoked_at' => $cred->revoked_at?->toIso8601String(),
                'created_at' => $cred->created_at?->toIso8601String(),
            ])->values()->all(),
            'attendances' => $person->attendance->map(static fn ($row): array => [
                'id' => $row->id,
                'scheduled_in' => $row->scheduled_in?->toIso8601String(),
                'scheduled_out' => $row->scheduled_out?->toIso8601String(),
                'clock_in' => $row->clock_in?->toIso8601String(),
                'clock_out' => $row->clock_out?->toIso8601String(),
                'status' => $row->status,
                'late_minutes' => $row->late_minutes,
                'early_leave_minutes' => $row->early_leave_minutes,
                'worked_minutes' => $row->worked_minutes,
                'overtime_minutes' => $row->overtime_minutes,
                'clock_method' => $row->clock_method,
            ])->values()->all(),
            'leave_requests' => $person->leaveRequests->map(static fn ($leave): array => [
                'id' => $leave->id,
                'leave_type' => $leave->leaveType?->name,
                'start_date' => $leave->start_date?->toDateString(),
                'end_date' => $leave->end_date?->toDateString(),
                'half_day' => $leave->half_day,
                'total_days' => $leave->total_days,
                'reason' => $leave->reason,
                'status' => $leave->status,
                'reviewed_at' => $leave->reviewed_at?->toIso8601String(),
                'review_notes' => $leave->review_notes,
            ])->values()->all(),
            'leave_balances' => $person->leaveBalances->map(static fn ($balance): array => [
                'year' => $balance->year,
                'leave_type' => $balance->leaveType?->name,
                'entitled_days' => $balance->entitled_days,
                'used_days' => $balance->used_days,
            ])->values()->all(),
            'regularizations' => $person->regularizations->map(static fn ($reg): array => [
                'id' => $reg->id,
                'target_date' => $reg->target_date?->toDateString(),
                'requested_clock_in' => $reg->requested_clock_in?->toIso8601String(),
                'requested_clock_out' => $reg->requested_clock_out?->toIso8601String(),
                'reason' => $reg->reason,
                'status' => $reg->status,
                'reviewed_at' => $reg->reviewed_at?->toIso8601String(),
                'review_notes' => $reg->review_notes,
            ])->values()->all(),
        ];
    }
}
