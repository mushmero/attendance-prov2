<?php

declare(strict_types=1);

namespace App\Imports;

use App\Models\Branch;
use App\Models\Departments;
use App\Models\Levels;
use App\Models\People;
use App\Models\Units;
use App\Services\PeopleNumberGenerator;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use Throwable;

class PeopleImport implements ToCollection, WithHeadingRow
{
    private int $importedCount = 0;

    /** @var list<array{row: int, message: string}> */
    private array $errors = [];

    public function __construct(
        private readonly int $userId,
        private readonly PeopleNumberGenerator $peopleNumberGenerator,
        private readonly bool $isSuperadmin = false,
    ) {}

    public function collection(Collection $rows): void
    {
        foreach ($rows as $index => $row) {
            $rowNumber = (int) $index + 2;
            $fullname = trim((string) ($row['fullname'] ?? ''));

            if ($fullname === '') {
                $this->errors[] = ['row' => $rowNumber, 'message' => 'Fullname is required.'];

                continue;
            }

            if (mb_strlen($fullname) > 255) {
                $this->errors[] = ['row' => $rowNumber, 'message' => 'Fullname exceeds 255 characters.'];

                continue;
            }

            $levelInput = trim((string) ($row['level'] ?? ''));
            if ($levelInput === '') {
                $this->errors[] = ['row' => $rowNumber, 'message' => 'Level is required.'];

                continue;
            }

            $level = Levels::query()
                ->when(! $this->isSuperadmin, fn ($q) => $q->where('user_id', $this->userId))
                ->where(static function ($q) use ($levelInput): void {
                    $q->whereRaw('LOWER(name) = ?', [strtolower($levelInput)])
                        ->orWhereRaw('LOWER(tag) = ?', [strtolower($levelInput)]);
                })
                ->first();

            if ($level === null) {
                $this->errors[] = ['row' => $rowNumber, 'message' => "Level '{$levelInput}' was not found."];

                continue;
            }

            $department = null;
            $deptInput = trim((string) ($row['department'] ?? ''));
            if ($deptInput !== '') {
                $department = Departments::query()
                    ->when(! $this->isSuperadmin, fn ($q) => $q->where('user_id', $this->userId))
                    ->where(static function ($q) use ($deptInput): void {
                        $q->whereRaw('LOWER(name) = ?', [strtolower($deptInput)])
                            ->orWhereRaw('LOWER(tag) = ?', [strtolower($deptInput)]);
                    })
                    ->first();

                if ($department === null) {
                    $this->errors[] = ['row' => $rowNumber, 'message' => "Department '{$deptInput}' was not found."];

                    continue;
                }
            }

            $unit = null;
            $unitInput = trim((string) ($row['unit'] ?? ''));
            if ($unitInput !== '') {
                $unit = Units::query()
                    ->when(! $this->isSuperadmin, fn ($q) => $q->where('user_id', $this->userId))
                    ->where(static function ($q) use ($unitInput): void {
                        $q->whereRaw('LOWER(name) = ?', [strtolower($unitInput)])
                            ->orWhereRaw('LOWER(tag) = ?', [strtolower($unitInput)]);
                    })
                    ->first();

                if ($unit === null) {
                    $this->errors[] = ['row' => $rowNumber, 'message' => "Unit '{$unitInput}' was not found."];

                    continue;
                }
            }

            $branch = null;
            $branchInput = trim((string) ($row['branch'] ?? ''));
            if ($branchInput !== '') {
                $branch = Branch::query()
                    ->when(! $this->isSuperadmin, fn ($q) => $q->where('user_id', $this->userId))
                    ->where(static function ($q) use ($branchInput): void {
                        $q->whereRaw('LOWER(code) = ?', [strtolower($branchInput)])
                            ->orWhereRaw('LOWER(name) = ?', [strtolower($branchInput)]);
                    })
                    ->first();

                if ($branch === null) {
                    $this->errors[] = ['row' => $rowNumber, 'message' => "Branch '{$branchInput}' was not found."];

                    continue;
                }
            }

            $genderInput = trim((string) ($row['gender'] ?? ''));
            if ($genderInput !== '' && ! in_array($genderInput, ['Male', 'Female', 'Prefer Not To Say'], true)) {
                $this->errors[] = ['row' => $rowNumber, 'message' => "Invalid gender '{$genderInput}'."];

                continue;
            }

            $statusInput = strtolower(trim((string) ($row['employment_status'] ?? '')));
            $employmentStatus = $statusInput !== '' ? $statusInput : People::STATUS_ACTIVE;
            if (! in_array($employmentStatus, People::EMPLOYMENT_STATUSES, true)) {
                $this->errors[] = ['row' => $rowNumber, 'message' => "Invalid employment_status '{$employmentStatus}'."];

                continue;
            }

            $joinedAt = null;
            $rawJoined = $row['joined_at'] ?? '';
            $joinedInput = trim((string) $rawJoined);
            if ($joinedInput !== '') {
                try {
                    if (is_numeric($rawJoined)) {
                        $joinedAt = Carbon::instance(
                            Date::excelToDateTimeObject((float) $rawJoined)
                        )->toDateString();
                    } else {
                        $joinedAt = Carbon::parse($joinedInput)->toDateString();
                    }
                } catch (Throwable) {
                    $this->errors[] = ['row' => $rowNumber, 'message' => "Invalid joined_at date '{$joinedInput}'."];

                    continue;
                }
            }

            try {
                People::create([
                    'fullname' => $fullname,
                    'gender' => $genderInput !== '' ? $genderInput : null,
                    'level_id' => $level->id,
                    'department_id' => $department?->id,
                    'unit_id' => $unit?->id,
                    'branch_id' => $branch?->id,
                    'employment_status' => $employmentStatus,
                    'joined_at' => $joinedAt,
                    'user_id' => $this->userId,
                    'people_no' => $this->peopleNumberGenerator->generate(
                        'MY',
                        $department?->id,
                        $unit?->id,
                    ),
                ]);

                $this->importedCount++;
            } catch (Throwable) {
                $this->errors[] = ['row' => $rowNumber, 'message' => 'Failed to save staff record.'];
            }
        }
    }

    public function getImportedCount(): int
    {
        return $this->importedCount;
    }

    /**
     * @return list<array{row: int, message: string}>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }
}
