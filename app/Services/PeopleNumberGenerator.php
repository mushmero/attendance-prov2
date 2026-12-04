<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Helper;
use App\Models\Departments;
use App\Models\Units;
use Illuminate\Support\Str;

class PeopleNumberGenerator
{
    public function generate(string $initial, int|string|null $departmentId, int|string|null $unitId): string
    {
        $departmentTag = $departmentId ? (Departments::where('id', $departmentId)->value('tag') ?? '') : '';
        $unitTag = $unitId ? (Units::where('id', $unitId)->value('tag') ?? '') : '';

        return Str::upper(Helper::generataPeopleNo($initial, (string) $departmentTag, (string) $unitTag));
    }
}
