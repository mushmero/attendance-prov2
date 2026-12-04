<?php

declare(strict_types=1);

use App\Exports\GeneralExportArray;
use App\Models\Attendance;
use App\Models\AttendanceRegularization;
use App\Models\Branch;
use App\Models\Departments;
use App\Models\Device;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Levels;
use App\Models\People;
use App\Models\Shift;
use App\Models\Units;
use App\Models\User;
use App\Services\EnterpriseReportService;
use Carbon\Carbon;
use Maatwebsite\Excel\Excel;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

function createReportingUser(string $roleName, string $email): User
{
    $user = User::create([
        'name' => $roleName.' User',
        'email' => $email,
        'password' => bcrypt('StrongP@ssw0rd123!'),
    ]);

    $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
    foreach (['reports', 'reports.export'] as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        $role->givePermissionTo($perm);
    }
    $user->assignRole($role);

    return $user;
}

function seedEnterpriseDataset(User $owner, string $prefix = 'A'): array
{
    $branch = Branch::create([
        'name' => 'HQ Branch '.$prefix,
        'code' => 'HQ'.$prefix,
        'user_id' => $owner->id,
    ]);
    $dept = Departments::create([
        'name' => 'Engineering '.$prefix,
        'tag' => 'ENG'.$prefix,
        'user_id' => $owner->id,
    ]);
    $unit = Units::create([
        'name' => 'Platform '.$prefix,
        'tag' => 'PLT'.$prefix,
        'user_id' => $owner->id,
    ]);
    $level = Levels::create([
        'name' => 'Senior '.$prefix,
        'tag' => 'SNR'.$prefix,
        'user_id' => $owner->id,
    ]);
    $shift = Shift::create([
        'name' => 'Day Shift '.$prefix,
        'code' => 'DAY'.$prefix,
        'start_time' => '09:00:00',
        'end_time' => '18:00:00',
        'work_days' => [1, 2, 3, 4, 5],
        'user_id' => $owner->id,
    ]);

    $person = People::create([
        'fullname' => 'Alice '.$prefix,
        'gender' => 'Female',
        'level_id' => $level->id,
        'department_id' => $dept->id,
        'unit_id' => $unit->id,
        'branch_id' => $branch->id,
        'user_id' => $owner->id,
        'people_no' => 'STF'.$prefix.'001',
    ]);

    $device = Device::create([
        'name' => 'Lobby Kiosk '.$prefix,
        'device_uid' => 'KIOSK-'.$prefix.'-01',
        'type' => Device::TYPE_KIOSK,
        'location' => 'Lobby '.$prefix,
        'allowed_methods' => ['kiosk', 'nfc_card'],
        'api_token_hash' => hash('sha256', 'token-'.$prefix),
        'is_active' => true,
        'last_heartbeat_at' => Carbon::now(),
        'user_id' => $owner->id,
    ]);

    $attNormal = Attendance::create([
        'people_no' => $person->people_no,
        'shift_id' => $shift->id,
        'clock_in' => Carbon::now()->setTime(8, 55),
        'clock_out' => Carbon::now()->setTime(19, 0),
        'status' => 'Normal',
        'late_minutes' => 0,
        'early_leave_minutes' => 0,
        'worked_minutes' => 600,
        'overtime_minutes' => 60,
        'clock_method' => 'nfc_card',
        'device_id' => $device->device_uid,
    ]);

    $attLate = Attendance::create([
        'people_no' => $person->people_no,
        'shift_id' => $shift->id,
        'clock_in' => Carbon::now()->setTime(9, 25),
        'clock_out' => Carbon::now()->setTime(18, 0),
        'status' => 'Late',
        'late_minutes' => 25,
        'early_leave_minutes' => 0,
        'worked_minutes' => 515,
        'overtime_minutes' => 0,
        'clock_method' => 'mobile',
        'device_id' => $device->device_uid,
    ]);

    $leaveType = LeaveType::create([
        'name' => 'Annual Leave '.$prefix,
        'code' => 'AL'.$prefix,
        'default_days_per_year' => 14,
        'user_id' => $owner->id,
    ]);

    LeaveBalance::create([
        'people_id' => $person->id,
        'leave_type_id' => $leaveType->id,
        'year' => (int) Carbon::now()->year,
        'entitled_days' => 14,
        'used_days' => 2,
        'user_id' => $owner->id,
    ]);

    LeaveRequest::create([
        'people_id' => $person->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => Carbon::now()->toDateString(),
        'end_date' => Carbon::now()->addDay()->toDateString(),
        'total_days' => 2,
        'reason' => 'Family trip',
        'status' => LeaveRequest::STATUS_APPROVED,
        'reviewed_by' => $owner->id,
        'reviewed_at' => Carbon::now(),
        'user_id' => $owner->id,
    ]);

    AttendanceRegularization::create([
        'attendance_id' => $attLate->id,
        'people_id' => $person->id,
        'target_date' => Carbon::now()->toDateString(),
        'requested_clock_in' => Carbon::now()->setTime(9, 0),
        'requested_clock_out' => Carbon::now()->setTime(18, 0),
        'reason' => 'Traffic jam',
        'status' => AttendanceRegularization::STATUS_PENDING,
        'user_id' => $owner->id,
    ]);

    return compact('branch', 'dept', 'unit', 'level', 'shift', 'person', 'device', 'leaveType', 'attNormal', 'attLate');
}

test('all 7 enterprise report types render with expected columns and KPIs', function () {
    $admin = createReportingUser('Superadmin', 'super@enterprise.test');
    $data = seedEnterpriseDataset($admin, 'A');
    $this->actingAs($admin);

    foreach (EnterpriseReportService::REPORT_TYPES as $type) {
        $this->get('/reports?report_type='.$type)
            ->assertOk()
            ->assertViewHas('activeReportType', $type)
            ->assertViewHas('kpis');
    }

    $service = app(EnterpriseReportService::class);

    $detailed = $service->build('detailed', ['filter' => 'Today'], null);
    expect($detailed['kpis']['total_records'])->toBe(2)
        ->and($detailed['kpis']['on_time'])->toBe(1)
        ->and($detailed['kpis']['late_or_absent'])->toBe(1)
        ->and($detailed['kpis']['total_ot_hours'])->toBe(1.0);

    $summary = $service->build('department_summary', ['filter' => 'ThisMonth'], null);
    expect($summary['export_rows'])->toHaveCount(1)
        ->and($summary['export_rows'][0][0])->toBe($data['branch']->name)
        ->and($summary['export_rows'][0][3])->toBe(2);

    $lateness = $service->build('lateness', ['filter' => 'All'], null);
    expect($lateness['export_rows'])->toHaveCount(1)
        ->and($lateness['export_rows'][0][4])->toBe(1)
        ->and($lateness['export_rows'][0][5])->toBe(25);

    $overtime = $service->build('overtime', ['filter' => 'All'], null);
    expect($overtime['export_rows'])->toHaveCount(1)
        ->and($overtime['export_rows'][0][6])->toBe(1.0);

    $leaves = $service->build('leaves', ['filter' => 'All'], null);
    expect($leaves['export_rows'])->toHaveCount(1)
        ->and($leaves['export_rows'][0][7])->toBe(12.0)
        ->and($leaves['export_rows'][0][9])->toBe(1);

    $regs = $service->build('regularizations', ['filter' => 'All'], null);
    expect($regs['export_rows'])->toHaveCount(1)
        ->and($regs['export_rows'][0][6])->toBe('pending');

    $devices = $service->build('devices', ['filter' => 'All'], null);
    expect($devices['export_rows'])->toHaveCount(1)
        ->and($devices['export_rows'][0][4])->toBe('Online')
        ->and($devices['export_rows'][0][6])->toBe(2)
        ->and($devices['export_rows'][0][8])->toBe('NFC: 1, Mobile: 1, Biometric: 0');
});

test('multi-dimensional filters and 93-day custom range cap work', function () {
    $admin = createReportingUser('Superadmin', 'filter@enterprise.test');
    $data = seedEnterpriseDataset($admin, 'F');
    $this->actingAs($admin);

    // Multi-dimensional filter matching nfc_card
    $this->get('/reports?'.http_build_query([
        'report_type' => 'detailed',
        'branch_id' => $data['branch']->id,
        'department_id' => $data['dept']->id,
        'unit_id' => $data['unit']->id,
        'shift_id' => $data['shift']->id,
        'status' => 'Normal',
        'clock_method' => 'nfc_card',
    ]))
        ->assertOk()
        ->assertSee('STFF001');

    // 93-day custom range passes
    $from = '2026-01-01';
    $to93 = Carbon::parse($from)->addDays(93)->toDateString();
    $this->get('/reports?filter=Custom&fromDate='.$from.'&toDate='.$to93)
        ->assertOk();

    // 94-day custom range fails validation
    $to94 = Carbon::parse($from)->addDays(94)->toDateString();
    $this->get('/reports?filter=Custom&fromDate='.$from.'&toDate='.$to94)
        ->assertSessionHasErrors('toDate');
});

test('exports support xlsx and csv, return json when empty, and sanitize formulas', function () {
    $admin = createReportingUser('Superadmin', 'export@enterprise.test');
    $this->actingAs($admin);

    // Empty dataset -> JSON status=false
    $this->post('/reports/export', ['report_type' => 'detailed', 'filter' => 'Today'])
        ->assertOk()
        ->assertJson([
            'status' => false,
            'message' => 'No content found. Unable to export',
        ]);

    $data = seedEnterpriseDataset($admin, 'E');
    $data['person']->update(['fullname' => '=CMD|\'/C calc\'!A0']);

    $xlsxResponse = $this->post('/reports/export', [
        'report_type' => 'detailed',
        'filter' => 'Today',
        'format' => 'xlsx',
    ]);
    $xlsxResponse->assertOk();
    expect($xlsxResponse->headers->get('content-disposition'))->toContain('.xlsx');

    $csvResponse = $this->post('/reports/export', [
        'report_type' => 'detailed',
        'filter' => 'Today',
        'format' => 'csv',
    ]);
    $csvResponse->assertOk();
    expect($csvResponse->headers->get('content-disposition'))->toContain('.csv');

    // Formula-injection sanitization check on GeneralExportArray
    $service = app(EnterpriseReportService::class);
    $built = $service->build('detailed', ['filter' => 'Today'], null);
    $export = new GeneralExportArray($built['export_headers'], $built['export_rows'], 'test.csv', Excel::CSV);
    expect($export->array()[0][2])->toBe("'=CMD|'/C calc'!A0");
});

test('non-superadmin users are scoped to their own records across report types', function () {
    $ownerA = createReportingUser('ManagerA', 'managera@enterprise.test');
    $ownerB = createReportingUser('ManagerB', 'managerb@enterprise.test');

    seedEnterpriseDataset($ownerA, 'A');
    seedEnterpriseDataset($ownerB, 'B');

    $this->actingAs($ownerA);

    $this->get('/reports?report_type=detailed')
        ->assertOk()
        ->assertSee('STFA001')
        ->assertDontSee('STFB001');

    $this->get('/reports?report_type=devices')
        ->assertOk()
        ->assertSee('KIOSK-A-01')
        ->assertDontSee('KIOSK-B-01');

    $this->get('/reports?report_type=leaves')
        ->assertOk()
        ->assertSee('STFA001')
        ->assertDontSee('STFB001');

    $this->get('/reports?report_type=regularizations')
        ->assertOk()
        ->assertSee('STFA001')
        ->assertDontSee('STFB001');
});
