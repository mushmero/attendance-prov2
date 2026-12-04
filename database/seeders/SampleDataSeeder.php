<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\AttendanceRegularization;
use App\Models\Branch;
use App\Models\Departments;
use App\Models\Device;
use App\Models\Holiday;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Levels;
use App\Models\People;
use App\Models\PeopleCredential;
use App\Models\Shift;
use App\Models\ShiftAssignment;
use App\Models\Units;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class SampleDataSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('Skipping SampleDataSeeder in production environment.');

            return;
        }

        $owner = User::query()
            ->whereHas('roles', static fn ($q) => $q->where('name', 'Superadmin'))
            ->first();

        if ($owner === null) {
            $role = Role::firstOrCreate(['name' => 'Superadmin', 'guard_name' => 'web']);
            $owner = User::firstOrCreate(
                ['email' => 'admin@lapdash.com'],
                [
                    'name' => 'Super Admin',
                    'password' => Hash::make('Sup3r@dm!n2026'),
                ]
            );
            $owner->assignRole($role);
        }

        // 1. Branches
        $hqBranch = Branch::firstOrCreate(
            ['code' => 'HQ-KL'],
            [
                'name' => 'Kuala Lumpur HQ',
                'address' => 'Level 12, Menara Sentral, 50470 Kuala Lumpur',
                'timezone' => 'Asia/Kuala_Lumpur',
                'latitude' => 3.1390030,
                'longitude' => 101.6868550,
                'geofence_radius_meters' => 200,
                'is_active' => true,
                'user_id' => $owner->id,
            ]
        );

        $penangBranch = Branch::firstOrCreate(
            ['code' => 'PNG-01'],
            [
                'name' => 'Penang Regional Office',
                'address' => 'Suite 8-02, Bayan Lepas Tech Park, 11900 Penang',
                'timezone' => 'Asia/Kuala_Lumpur',
                'latitude' => 5.3302000,
                'longitude' => 100.2896000,
                'geofence_radius_meters' => 200,
                'is_active' => true,
                'user_id' => $owner->id,
            ]
        );

        // 2. Departments, Units, Levels
        $engDept = Departments::firstOrCreate(
            ['tag' => 'ENG'],
            ['name' => 'Engineering', 'user_id' => $owner->id]
        );
        $opsDept = Departments::firstOrCreate(
            ['tag' => 'OPS'],
            ['name' => 'Operations', 'user_id' => $owner->id]
        );
        $hrDept = Departments::firstOrCreate(
            ['tag' => 'HRD'],
            ['name' => 'Human Resources', 'user_id' => $owner->id]
        );

        $platformUnit = Units::firstOrCreate(
            ['tag' => 'PLT'],
            ['name' => 'Platform Team', 'user_id' => $owner->id]
        );
        $supportUnit = Units::firstOrCreate(
            ['tag' => 'SUP'],
            ['name' => 'Field Support', 'user_id' => $owner->id]
        );
        $peopleOpsUnit = Units::firstOrCreate(
            ['tag' => 'POP'],
            ['name' => 'People Ops', 'user_id' => $owner->id]
        );

        $seniorLevel = Levels::firstOrCreate(
            ['tag' => 'SNR'],
            ['name' => 'Senior', 'user_id' => $owner->id]
        );
        $execLevel = Levels::firstOrCreate(
            ['tag' => 'EXC'],
            ['name' => 'Executive', 'user_id' => $owner->id]
        );

        // 3. Shifts & Holiday
        $dayShift = Shift::firstOrCreate(
            ['code' => 'DAY-09'],
            [
                'name' => 'Standard Office (09:00 - 18:00)',
                'start_time' => '09:00:00',
                'end_time' => '18:00:00',
                'is_overnight' => false,
                'grace_minutes' => 10,
                'early_leave_grace_minutes' => 10,
                'break_minutes' => 60,
                'overtime_threshold_minutes' => 480,
                'work_days' => [1, 2, 3, 4, 5],
                'is_active' => true,
                'user_id' => $owner->id,
            ]
        );

        $nightShift = Shift::firstOrCreate(
            ['code' => 'NGT-22'],
            [
                'name' => 'Night Operations (22:00 - 06:00)',
                'start_time' => '22:00:00',
                'end_time' => '06:00:00',
                'is_overnight' => true,
                'grace_minutes' => 15,
                'early_leave_grace_minutes' => 10,
                'break_minutes' => 60,
                'overtime_threshold_minutes' => 420,
                'work_days' => [1, 2, 3, 4, 5],
                'is_active' => true,
                'user_id' => $owner->id,
            ]
        );

        ShiftAssignment::firstOrCreate(
            [
                'shift_id' => $dayShift->id,
                'assignable_type' => Departments::class,
                'assignable_id' => $engDept->id,
                'effective_from' => Carbon::now()->startOfYear()->toDateString(),
            ],
            [
                'effective_to' => null,
                'user_id' => $owner->id,
            ]
        );

        Holiday::firstOrCreate(
            ['name' => 'Sample Public Holiday'],
            [
                'holiday_date' => Carbon::now()->endOfMonth()->toDateString(),
                'country_code' => 'MY',
                'state' => null,
                'is_recurring' => true,
                'is_paid' => true,
                'user_id' => $owner->id,
            ]
        );

        // 4. Staff (People)
        $staffRows = [
            [
                'people_no' => 'MY2026ENG-PLT0001',
                'fullname' => 'Aiman Hakim',
                'gender' => 'Male',
                'level_id' => $seniorLevel->id,
                'department_id' => $engDept->id,
                'unit_id' => $platformUnit->id,
                'branch_id' => $hqBranch->id,
                'employment_status' => People::STATUS_ACTIVE,
                'joined_at' => '2024-03-01',
            ],
            [
                'people_no' => 'MY2026ENG-PLT0002',
                'fullname' => 'Nurul Izzah',
                'gender' => 'Female',
                'level_id' => $execLevel->id,
                'department_id' => $engDept->id,
                'unit_id' => $platformUnit->id,
                'branch_id' => $hqBranch->id,
                'employment_status' => People::STATUS_ACTIVE,
                'joined_at' => '2024-06-15',
            ],
            [
                'people_no' => 'MY2026OPS-SUP0003',
                'fullname' => 'Daniel Tan',
                'gender' => 'Male',
                'level_id' => $seniorLevel->id,
                'department_id' => $opsDept->id,
                'unit_id' => $supportUnit->id,
                'branch_id' => $penangBranch->id,
                'employment_status' => People::STATUS_ACTIVE,
                'joined_at' => '2025-01-10',
            ],
            [
                'people_no' => 'MY2026HRD-POP0004',
                'fullname' => 'Siti Aisyah',
                'gender' => 'Female',
                'level_id' => $execLevel->id,
                'department_id' => $hrDept->id,
                'unit_id' => $peopleOpsUnit->id,
                'branch_id' => $hqBranch->id,
                'employment_status' => People::STATUS_PROBATION,
                'joined_at' => '2026-10-01',
            ],
        ];

        $people = [];
        foreach ($staffRows as $row) {
            $people[] = People::firstOrCreate(
                ['people_no' => $row['people_no']],
                array_merge($row, [
                    'country' => 'MY',
                    'user_id' => $owner->id,
                ])
            );
        }

        // Assign supervisor to second staff member
        if ($people[1]->supervisor_id === null) {
            $people[1]->update(['supervisor_id' => $people[0]->id]);
        }

        // 5. Devices & Credentials
        $kioskDevice = Device::firstOrCreate(
            ['device_uid' => 'SAMPLE-KIOSK-HQ-01'],
            [
                'name' => 'HQ Lobby Kiosk',
                'type' => Device::TYPE_KIOSK,
                'location' => 'KL HQ Ground Floor',
                'allowed_methods' => ['kiosk', 'nfc_card', 'apple_nfc', 'android_nfc'],
                'api_token_hash' => hash('sha256', 'sample-device-token-hq-01'),
                'is_active' => true,
                'last_heartbeat_at' => Carbon::now()->subMinutes(2),
                'latitude' => 3.1390030,
                'longitude' => 101.6868550,
                'geofence_radius_meters' => 200,
                'user_id' => $owner->id,
            ]
        );

        PeopleCredential::firstOrCreate(
            [
                'credential_type' => PeopleCredential::TYPE_NFC_CARD,
                'credential_uid' => 'SAMPLE-NFC-0001',
            ],
            [
                'people_id' => $people[0]->id,
                'label' => 'Primary Staff Badge',
                'is_active' => true,
                'user_id' => $owner->id,
            ]
        );

        // 6. Leave Types, Balances & Sample Leave Request
        $annualLeave = LeaveType::firstOrCreate(
            ['code' => 'AL'],
            [
                'name' => 'Annual Leave',
                'default_days_per_year' => 14,
                'is_paid' => true,
                'requires_attachment' => false,
                'is_active' => true,
                'user_id' => $owner->id,
            ]
        );

        $medicalLeave = LeaveType::firstOrCreate(
            ['code' => 'MC'],
            [
                'name' => 'Medical Leave',
                'default_days_per_year' => 14,
                'is_paid' => true,
                'requires_attachment' => true,
                'is_active' => true,
                'user_id' => $owner->id,
            ]
        );

        $year = (int) Carbon::now()->year;
        foreach ($people as $person) {
            foreach ([$annualLeave, $medicalLeave] as $type) {
                LeaveBalance::firstOrCreate(
                    [
                        'people_id' => $person->id,
                        'leave_type_id' => $type->id,
                        'year' => $year,
                    ],
                    [
                        'entitled_days' => $type->default_days_per_year,
                        'used_days' => 0,
                        'user_id' => $owner->id,
                    ]
                );
            }
        }

        if (! LeaveRequest::query()->where('people_id', $people[1]->id)->exists()) {
            LeaveRequest::create([
                'people_id' => $people[1]->id,
                'leave_type_id' => $annualLeave->id,
                'start_date' => Carbon::now()->addDays(5)->toDateString(),
                'end_date' => Carbon::now()->addDays(6)->toDateString(),
                'half_day' => 'none',
                'total_days' => 2.0,
                'reason' => 'Family trip (sample pending request)',
                'status' => LeaveRequest::STATUS_PENDING,
                'user_id' => $owner->id,
            ]);
        }

        // 7. Sample Attendances (today + past 2 days)
        $today = Carbon::today();
        $samplePunches = [
            [
                'key' => 'sample-punch-001',
                'people_no' => $people[0]->people_no,
                'shift_id' => $dayShift->id,
                'clock_in' => $today->copy()->setTime(8, 52, 0),
                'clock_out' => $today->copy()->setTime(18, 35, 0),
                'late_minutes' => 0,
                'early_leave_minutes' => 0,
                'worked_minutes' => 523,
                'overtime_minutes' => 43,
                'status' => 'Normal',
                'clock_method' => 'nfc_card',
                'device_id' => $kioskDevice->device_uid,
            ],
            [
                'key' => 'sample-punch-002',
                'people_no' => $people[1]->people_no,
                'shift_id' => $dayShift->id,
                'clock_in' => $today->copy()->setTime(9, 28, 0),
                'clock_out' => $today->copy()->setTime(18, 5, 0),
                'late_minutes' => 28,
                'early_leave_minutes' => 0,
                'worked_minutes' => 457,
                'overtime_minutes' => 0,
                'status' => 'Late',
                'clock_method' => 'kiosk',
                'device_id' => $kioskDevice->device_uid,
            ],
            [
                'key' => 'sample-punch-003',
                'people_no' => $people[2]->people_no,
                'shift_id' => $nightShift->id,
                'clock_in' => $today->copy()->subDay()->setTime(21, 55, 0),
                'clock_out' => $today->copy()->setTime(6, 15, 0),
                'late_minutes' => 0,
                'early_leave_minutes' => 0,
                'worked_minutes' => 440,
                'overtime_minutes' => 20,
                'status' => 'Normal',
                'clock_method' => 'mobile',
                'device_id' => null,
            ],
            [
                'key' => 'sample-punch-004',
                'people_no' => $people[3]->people_no,
                'shift_id' => $dayShift->id,
                'clock_in' => null,
                'clock_out' => null,
                'late_minutes' => 0,
                'early_leave_minutes' => 0,
                'worked_minutes' => 0,
                'overtime_minutes' => 0,
                'status' => 'Absent',
                'clock_method' => 'system',
                'device_id' => null,
            ],
        ];

        foreach ($samplePunches as $punch) {
            $attendance = Attendance::firstOrCreate(
                ['idempotency_key' => $punch['key']],
                [
                    'people_no' => $punch['people_no'],
                    'shift_id' => $punch['shift_id'],
                    'scheduled_in' => $today->copy()->setTime(9, 0, 0),
                    'scheduled_out' => $today->copy()->setTime(18, 0, 0),
                    'clock_in' => $punch['clock_in'],
                    'clock_out' => $punch['clock_out'],
                    'late_minutes' => $punch['late_minutes'],
                    'early_leave_minutes' => $punch['early_leave_minutes'],
                    'worked_minutes' => $punch['worked_minutes'],
                    'overtime_minutes' => $punch['overtime_minutes'],
                    'status' => $punch['status'],
                    'clock_method' => $punch['clock_method'],
                    'device_id' => $punch['device_id'],
                ]
            );

            if ($punch['key'] === 'sample-punch-004' && ! AttendanceRegularization::query()->where('people_id', $people[3]->id)->exists()) {
                AttendanceRegularization::create([
                    'attendance_id' => $attendance->id,
                    'people_id' => $people[3]->id,
                    'target_date' => $today->toDateString(),
                    'requested_clock_in' => $today->copy()->setTime(8, 58, 0),
                    'requested_clock_out' => $today->copy()->setTime(18, 0, 0),
                    'reason' => 'Client site visit in morning (sample pending regularization)',
                    'status' => AttendanceRegularization::STATUS_PENDING,
                    'user_id' => $owner->id,
                ]);
            }
        }
    }
}
