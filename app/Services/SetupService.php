<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AppSetting;
use App\Models\Branch;
use App\Models\Departments;
use App\Models\LeaveType;
use App\Models\Levels;
use App\Models\Shift;
use App\Models\Units;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use DomainException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SetupService
{
    public const SETTING_COMPLETED_AT = 'setup_completed_at';

    public const SETTING_CLOCK_IN_LIMIT = 'clock_in_time_limit';

    public const SETTING_COMPANY_NAME = 'company_name';

    /**
     * Determine whether the one-time first-run setup has been completed.
     */
    public function isCompleted(): bool
    {
        try {
            if (! Schema::hasTable('module_appsetting')) {
                return false;
            }

            return AppSetting::query()
                ->where('parameter', self::SETTING_COMPLETED_AT)
                ->whereNotNull('value')
                ->where('value', '!=', '')
                ->exists();
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Execute the one-time initial environment setup atomically.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws DomainException When setup has already been completed.
     */
    public function complete(array $data, User $superadmin): void
    {
        Cache::lock('setup:complete', 30)->block(5, function () use ($data, $superadmin): void {
            DB::transaction(function () use ($data, $superadmin): void {
                $existingCompleted = AppSetting::query()
                    ->where('parameter', self::SETTING_COMPLETED_AT)
                    ->lockForUpdate()
                    ->first();

                if ($existingCompleted !== null && filled($existingCompleted->value)) {
                    throw new DomainException('Application setup has already been completed.');
                }

                // 1. Create initial Branch
                Branch::create([
                    'code' => strtoupper(trim((string) $data['branch_code'])),
                    'name' => trim((string) $data['branch_name']),
                    'timezone' => trim((string) $data['branch_timezone']),
                    'address' => filled($data['branch_address'] ?? null)
                        ? trim((string) $data['branch_address'])
                        : null,
                    'is_active' => true,
                    'user_id' => $superadmin->id,
                ]);

                // 2. Create initial Department, Unit, and Level (idempotent on partially seeded DB)
                Departments::firstOrCreate(
                    ['tag' => strtoupper(trim((string) $data['department_tag']))],
                    [
                        'name' => trim((string) $data['department_name']),
                        'user_id' => $superadmin->id,
                    ]
                );

                Units::firstOrCreate(
                    ['tag' => strtoupper(trim((string) $data['unit_tag']))],
                    [
                        'name' => trim((string) $data['unit_name']),
                        'user_id' => $superadmin->id,
                    ]
                );

                Levels::firstOrCreate(
                    ['tag' => strtoupper(trim((string) $data['level_tag']))],
                    [
                        'name' => trim((string) $data['level_name']),
                        'user_id' => $superadmin->id,
                    ]
                );

                // 3. Create initial default Shift
                $startTime = $this->normalizeTime((string) $data['start_time']);
                $endTime = $this->normalizeTime((string) $data['end_time']);
                $workDays = array_values(array_unique(array_map('intval', (array) $data['work_days'])));

                Shift::create([
                    'code' => strtoupper(trim((string) $data['shift_code'])),
                    'name' => trim((string) $data['shift_name']),
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'is_overnight' => $endTime < $startTime,
                    'grace_minutes' => (int) $data['grace_minutes'],
                    'early_leave_grace_minutes' => (int) ($data['early_leave_grace_minutes'] ?? 0),
                    'break_minutes' => (int) $data['break_minutes'],
                    'overtime_threshold_minutes' => (int) $data['overtime_threshold_minutes'],
                    'work_days' => $workDays,
                    'is_active' => true,
                    'user_id' => $superadmin->id,
                ]);

                // 4. Create default LeaveTypes if provided
                if (array_key_exists('annual_leave_days', $data) && $data['annual_leave_days'] !== null && $data['annual_leave_days'] !== '') {
                    LeaveType::firstOrCreate(
                        ['code' => 'AL'],
                        [
                            'name' => 'Annual Leave',
                            'default_days_per_year' => (float) $data['annual_leave_days'],
                            'is_paid' => true,
                            'requires_attachment' => false,
                            'is_active' => true,
                            'user_id' => $superadmin->id,
                        ]
                    );
                }

                if (array_key_exists('medical_leave_days', $data) && $data['medical_leave_days'] !== null && $data['medical_leave_days'] !== '') {
                    LeaveType::firstOrCreate(
                        ['code' => 'MC'],
                        [
                            'name' => 'Medical Leave',
                            'default_days_per_year' => (float) $data['medical_leave_days'],
                            'is_paid' => true,
                            'requires_attachment' => true,
                            'is_active' => true,
                            'user_id' => $superadmin->id,
                        ]
                    );
                }

                // 5. Save AppSettings (clock_in_time_limit and optional company_name)
                $clockInLimit = filled($data['clock_in_time_limit'] ?? null)
                    ? $this->normalizeTime((string) $data['clock_in_time_limit'])
                    : '09:00:00';

                AppSetting::updateOrCreate(
                    ['parameter' => self::SETTING_CLOCK_IN_LIMIT],
                    [
                        'value' => $clockInLimit,
                        'user_id' => $superadmin->id,
                    ]
                );

                if (filled($data['company_name'] ?? null)) {
                    AppSetting::updateOrCreate(
                        ['parameter' => self::SETTING_COMPANY_NAME],
                        [
                            'value' => trim((string) $data['company_name']),
                            'user_id' => $superadmin->id,
                        ]
                    );
                }

                // 6. Generate all missing route permissions and sync them to Superadmin
                (new PermissionSeeder)->run();

                // 7. Persist setup_completed_at lock timestamp
                AppSetting::updateOrCreate(
                    ['parameter' => self::SETTING_COMPLETED_AT],
                    [
                        'value' => now()->toIso8601String(),
                        'user_id' => $superadmin->id,
                    ]
                );
            });
        });
    }

    private function normalizeTime(string $time): string
    {
        $trimmed = trim($time);

        return strlen($trimmed) === 5 ? $trimmed.':00' : $trimmed;
    }
}
