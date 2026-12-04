<?php

declare(strict_types=1);

use App\Models\Attendance;
use App\Models\AttendanceRegularization;
use App\Models\Branch;
use App\Models\Departments;
use App\Models\Device;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Levels;
use App\Models\People;
use App\Models\PeopleCredential;
use App\Models\Shift;
use App\Models\Units;
use Illuminate\Support\Facades\Artisan;

test('SampleDataSeeder is idempotent and populates sample records across all modules', function () {
    Artisan::call('db:seed', ['--class' => 'SampleDataSeeder']);
    Artisan::call('db:seed', ['--class' => 'SampleDataSeeder']);

    expect(Branch::count())->toBe(2);
    expect(Departments::count())->toBe(3);
    expect(Units::count())->toBe(3);
    expect(Levels::count())->toBe(2);
    expect(Shift::count())->toBe(2);
    expect(Holiday::count())->toBe(1);
    expect(People::whereNotNull('branch_id')->whereNotNull('department_id')->count())->toBe(4);
    expect(Device::count())->toBe(1);
    expect(PeopleCredential::count())->toBe(1);
    expect(LeaveType::count())->toBe(2);
    expect(LeaveRequest::count())->toBe(1);
    expect(Attendance::count())->toBe(4);
    expect(AttendanceRegularization::count())->toBe(1);
});
