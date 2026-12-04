<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\People;
use App\Models\User;

class PeoplePolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->hasRole('Superadmin')) {
            return true;
        }

        return null;
    }

    public function view(User $user, People $person): bool
    {
        return $this->isCreator($user, $person)
            || $this->isSelf($user, $person)
            || $this->isSupervisor($user, $person);
    }

    public function update(User $user, People $person): bool
    {
        return $this->isCreator($user, $person)
            || $this->isSupervisor($user, $person);
    }

    public function delete(User $user, People $person): bool
    {
        return $this->isCreator($user, $person);
    }

    private function isCreator(User $user, People $person): bool
    {
        return $person->user_id !== null && (int) $person->user_id === (int) $user->id;
    }

    private function isSelf(User $user, People $person): bool
    {
        return $person->account_user_id !== null && (int) $person->account_user_id === (int) $user->id;
    }

    private function isSupervisor(User $user, People $person): bool
    {
        $managerProfileId = $user->peopleProfile?->id;

        return $managerProfileId !== null
            && $person->supervisor_id !== null
            && (int) $person->supervisor_id === (int) $managerProfileId;
    }
}
