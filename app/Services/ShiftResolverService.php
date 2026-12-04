<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Departments;
use App\Models\Holiday;
use App\Models\People;
use App\Models\Shift;
use App\Models\ShiftAssignment;
use App\Models\Units;
use Carbon\Carbon;

class ShiftResolverService
{
    /**
     * Resolve the effective active Shift for a person on a given date.
     * Precedence: People > Unit > Department > active default Shift.
     */
    public function resolveForPerson(People $person, Carbon $date): ?Shift
    {
        $dateString = $date->toDateString();

        $candidates = [
            [People::class, $person->id],
        ];

        if ($person->unit_id !== null) {
            $candidates[] = [Units::class, (int) $person->unit_id];
        }

        if ($person->department_id !== null) {
            $candidates[] = [Departments::class, (int) $person->department_id];
        }

        foreach ($candidates as [$assignableType, $assignableId]) {
            $assignment = ShiftAssignment::query()
                ->with('shift')
                ->where('assignable_type', $assignableType)
                ->where('assignable_id', $assignableId)
                ->whereDate('effective_from', '<=', $dateString)
                ->where(function ($query) use ($dateString): void {
                    $query->whereNull('effective_to')
                        ->orWhereDate('effective_to', '>=', $dateString);
                })
                ->whereHas('shift', static function ($query): void {
                    $query->where('is_active', true);
                })
                ->orderByDesc('effective_from')
                ->orderByDesc('id')
                ->first();

            if ($assignment?->shift !== null) {
                return $assignment->shift;
            }
        }

        return Shift::query()
            ->where('is_active', true)
            ->when($person->user_id, static function ($query, $userId): void {
                $query->where('user_id', $userId);
            })
            ->orderBy('id')
            ->first();
    }

    /**
     * Determine whether the given date is a holiday for the optional person's location.
     */
    public function isHoliday(Carbon $date, ?People $person = null): bool
    {
        $dateString = $date->toDateString();
        $month = $date->month;
        $day = $date->day;

        $query = Holiday::query()->where(function ($q) use ($dateString, $month, $day): void {
            $q->whereDate('holiday_date', $dateString)
                ->orWhere(function ($rec) use ($month, $day): void {
                    $rec->where('is_recurring', true)
                        ->whereMonth('holiday_date', $month)
                        ->whereDay('holiday_date', $day);
                });
        });

        $country = is_string($person?->country) ? trim($person->country) : '';
        $state = is_string($person?->state) ? trim($person->state) : '';

        $query->where(function ($q) use ($country): void {
            $q->whereNull('country_code')->orWhere('country_code', '');
            if ($country !== '') {
                $q->orWhereRaw('LOWER(country_code) = ?', [strtolower($country)]);
            }
        });

        $query->where(function ($q) use ($state): void {
            $q->whereNull('state')->orWhere('state', '');
            if ($state !== '') {
                $q->orWhereRaw('LOWER(state) = ?', [strtolower($state)]);
            }
        });

        return $query->exists();
    }

    /**
     * Determine whether the given date is a configured work day for the shift.
     * Uses ISO-8601 weekday numbers (1 = Monday ... 7 = Sunday).
     */
    public function isWorkDay(Shift $shift, Carbon $date): bool
    {
        $workDays = array_map('intval', is_array($shift->work_days) ? $shift->work_days : []);

        return in_array($date->dayOfWeekIso, $workDays, true);
    }
}
