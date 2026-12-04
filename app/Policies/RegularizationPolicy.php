<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AttendanceRegularization;
use App\Models\People;
use App\Models\User;

class RegularizationPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->hasRole('Superadmin')) {
            return true;
        }

        return null;
    }

    public function view(User $user, AttendanceRegularization $regularization): bool
    {
        return $this->isCreator($user, $regularization)
            || $this->isSelf($user, $regularization)
            || $this->isSupervisor($user, $regularization->person);
    }

    public function approve(User $user, AttendanceRegularization $regularization): bool
    {
        return $this->isCreator($user, $regularization)
            || $this->isSupervisor($user, $regularization->person);
    }

    public function reject(User $user, AttendanceRegularization $regularization): bool
    {
        return $this->isCreator($user, $regularization)
            || $this->isSupervisor($user, $regularization->person);
    }

    public function delete(User $user, AttendanceRegularization $regularization): bool
    {
        return $this->isCreator($user, $regularization)
            || $this->isSelf($user, $regularization);
    }

    private function isCreator(User $user, AttendanceRegularization $regularization): bool
    {
        if ($regularization->user_id !== null && (int) $regularization->user_id === (int) $user->id) {
            return true;
        }

        return $regularization->person !== null
            && $regularization->person->user_id !== null
            && (int) $regularization->person->user_id === (int) $user->id;
    }

    private function isSelf(User $user, AttendanceRegularization $regularization): bool
    {
        $person = $regularization->person;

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
