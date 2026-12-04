<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\LeaveRequest;
use App\Models\People;
use App\Models\User;

class LeaveRequestPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->hasRole('Superadmin')) {
            return true;
        }

        return null;
    }

    public function view(User $user, LeaveRequest $leaveRequest): bool
    {
        return $this->isCreator($user, $leaveRequest)
            || $this->isSelf($user, $leaveRequest)
            || $this->isSupervisor($user, $leaveRequest->person);
    }

    public function approve(User $user, LeaveRequest $leaveRequest): bool
    {
        return $this->isCreator($user, $leaveRequest)
            || $this->isSupervisor($user, $leaveRequest->person);
    }

    public function reject(User $user, LeaveRequest $leaveRequest): bool
    {
        return $this->isCreator($user, $leaveRequest)
            || $this->isSupervisor($user, $leaveRequest->person);
    }

    public function cancel(User $user, LeaveRequest $leaveRequest): bool
    {
        return $this->isCreator($user, $leaveRequest)
            || $this->isSelf($user, $leaveRequest)
            || $this->isSupervisor($user, $leaveRequest->person);
    }

    public function delete(User $user, LeaveRequest $leaveRequest): bool
    {
        return $this->isCreator($user, $leaveRequest)
            || $this->isSelf($user, $leaveRequest);
    }

    private function isCreator(User $user, LeaveRequest $leaveRequest): bool
    {
        if ($leaveRequest->user_id !== null && (int) $leaveRequest->user_id === (int) $user->id) {
            return true;
        }

        return $leaveRequest->person !== null
            && $leaveRequest->person->user_id !== null
            && (int) $leaveRequest->person->user_id === (int) $user->id;
    }

    private function isSelf(User $user, LeaveRequest $leaveRequest): bool
    {
        $person = $leaveRequest->person;

        return $person !== null
            && $person->account_user_id !== null
            && (int) $person->account_user_id === (int) $user->id;
    }

    private function isSupervisor(User $user, ?People $person): bool
    {
        if ($person === null) {
            return false;
        }

        $managerProfileId = $user->peopleProfile?->id;

        return $managerProfileId !== null
            && $person->supervisor_id !== null
            && (int) $person->supervisor_id === (int) $managerProfileId;
    }
}
