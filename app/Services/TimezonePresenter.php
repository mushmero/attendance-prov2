<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\People;
use App\Models\User;
use Carbon\CarbonInterface;

class TimezonePresenter
{
    /**
     * Resolve the display/evaluation timezone from a person's branch, user's profile branch, or app default.
     */
    public function resolveTimezone(?People $person = null, ?User $user = null): string
    {
        $personTimezone = $person?->branch?->timezone;
        if ($this->isValidTimezone($personTimezone)) {
            return (string) $personTimezone;
        }

        $userTimezone = $user?->peopleProfile?->branch?->timezone;
        if ($this->isValidTimezone($userTimezone)) {
            return (string) $userTimezone;
        }

        $appTimezone = (string) config('app.timezone', 'UTC');

        return $this->isValidTimezone($appTimezone) ? $appTimezone : 'UTC';
    }

    /**
     * Format a Carbon date/time in the given timezone (or app default if null/invalid).
     */
    public function format(?CarbonInterface $dt, ?string $timezone = null, string $format = 'Y-m-d H:i:s'): string
    {
        if ($dt === null) {
            return '';
        }

        $targetTimezone = $this->isValidTimezone($timezone)
            ? (string) $timezone
            : (string) config('app.timezone', 'UTC');

        return $dt->copy()->setTimezone($targetTimezone)->format($format);
    }

    public function isValidTimezone(?string $timezone): bool
    {
        if ($timezone === null || trim($timezone) === '') {
            return false;
        }

        return in_array($timezone, timezone_identifiers_list(), true);
    }
}
