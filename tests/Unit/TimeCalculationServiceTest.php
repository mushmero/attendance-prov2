<?php

declare(strict_types=1);

use App\Models\Shift;
use App\Services\TimeCalculationService;
use Carbon\Carbon;

function makeDayShift(array $overrides = []): Shift
{
    $shift = new Shift;
    $shift->name = 'Morning Shift';
    $shift->code = 'MORN';
    $shift->start_time = '09:00:00';
    $shift->end_time = '18:00:00';
    $shift->is_overnight = false;
    $shift->grace_minutes = 15;
    $shift->early_leave_grace_minutes = 10;
    $shift->break_minutes = 60;
    $shift->overtime_threshold_minutes = 480;
    $shift->work_days = [1, 2, 3, 4, 5];
    $shift->is_active = true;

    foreach ($overrides as $key => $value) {
        $shift->{$key} = $value;
    }

    return $shift;
}

test('clock in on time and within grace period yields zero late minutes and Normal status', function () {
    $service = new TimeCalculationService;
    $shift = makeDayShift(['grace_minutes' => 15]);

    $onTime = Carbon::create(2026, 6, 15, 8, 55, 0, 'UTC');
    $metricsOnTime = $service->calculateClockInMetrics($shift, $onTime);
    expect($metricsOnTime['late_minutes'])->toBe(0);
    expect($metricsOnTime['status'])->toBe('Normal');

    $withinGrace = Carbon::create(2026, 6, 15, 9, 15, 0, 'UTC');
    $metricsGrace = $service->calculateClockInMetrics($shift, $withinGrace);
    expect($metricsGrace['late_minutes'])->toBe(0);
    expect($metricsGrace['status'])->toBe('Normal');
});

test('clock in beyond grace period yields late minutes and Late status', function () {
    $service = new TimeCalculationService;
    $shift = makeDayShift(['grace_minutes' => 15]);

    $late = Carbon::create(2026, 6, 15, 9, 25, 0, 'UTC');
    $metrics = $service->calculateClockInMetrics($shift, $late);

    expect($metrics['late_minutes'])->toBe(25);
    expect($metrics['status'])->toBe('Late');
});

test('holiday clock in sets status to Holiday even if late', function () {
    $service = new TimeCalculationService;
    $shift = makeDayShift(['grace_minutes' => 10]);

    $clockIn = Carbon::create(2026, 6, 15, 9, 30, 0, 'UTC');
    $metrics = $service->calculateClockInMetrics($shift, $clockIn, true);

    expect($metrics['is_holiday'])->toBeTrue();
    expect($metrics['status'])->toBe('Holiday');
    expect($metrics['late_minutes'])->toBe(30);
});

test('clock out calculates early leave, break deduction, worked minutes, and overtime', function () {
    $service = new TimeCalculationService;
    $shift = makeDayShift([
        'break_minutes' => 60,
        'early_leave_grace_minutes' => 10,
        'overtime_threshold_minutes' => 480,
    ]);

    $clockIn = Carbon::create(2026, 6, 15, 9, 0, 0, 'UTC');
    $scheduledOut = Carbon::create(2026, 6, 15, 18, 0, 0, 'UTC');

    // Left 2 hours late (20:00) -> 11h gross - 1h break = 600m worked, 120m OT, 0 early leave
    $overtimeOut = Carbon::create(2026, 6, 15, 20, 0, 0, 'UTC');
    $otMetrics = $service->calculateClockOutMetrics($shift, $clockIn, $overtimeOut, $scheduledOut);
    expect($otMetrics['early_leave_minutes'])->toBe(0);
    expect($otMetrics['worked_minutes'])->toBe(600);
    expect($otMetrics['overtime_minutes'])->toBe(120);

    // Left within early leave grace (17:52) -> 0 early leave
    $graceOut = Carbon::create(2026, 6, 15, 17, 52, 0, 'UTC');
    $graceMetrics = $service->calculateClockOutMetrics($shift, $clockIn, $graceOut, $scheduledOut);
    expect($graceMetrics['early_leave_minutes'])->toBe(0);

    // Left early (17:30) -> 30m early leave
    $earlyOut = Carbon::create(2026, 6, 15, 17, 30, 0, 'UTC');
    $earlyMetrics = $service->calculateClockOutMetrics($shift, $clockIn, $earlyOut, $scheduledOut);
    expect($earlyMetrics['early_leave_minutes'])->toBe(30);
    expect($earlyMetrics['worked_minutes'])->toBe(450);
    expect($earlyMetrics['overtime_minutes'])->toBe(0);
});

test('break deduction is skipped when gross duration is less than or equal to break minutes', function () {
    $service = new TimeCalculationService;
    $shift = makeDayShift(['break_minutes' => 60]);

    $clockIn = Carbon::create(2026, 6, 15, 9, 0, 0, 'UTC');
    $clockOut = Carbon::create(2026, 6, 15, 9, 45, 0, 'UTC');

    $res = $service->calculateWorkedAndOvertimeMinutes($clockIn, $clockOut, $shift);
    expect($res['worked_minutes'])->toBe(45);
    expect($res['overtime_minutes'])->toBe(0);
});

test('overnight shift scheduled window crosses midnight and calculates metrics accurately', function () {
    $service = new TimeCalculationService;
    $nightShift = makeDayShift([
        'name' => 'Night Shift',
        'code' => 'NGT',
        'start_time' => '22:00:00',
        'end_time' => '06:00:00',
        'is_overnight' => true,
        'grace_minutes' => 10,
        'break_minutes' => 30,
        'overtime_threshold_minutes' => 450,
    ]);

    $clockIn = Carbon::create(2026, 6, 15, 22, 5, 0, 'UTC');
    $inMetrics = $service->calculateClockInMetrics($nightShift, $clockIn);

    expect($inMetrics['scheduled_in']->format('Y-m-d H:i:s'))->toBe('2026-06-15 22:00:00');
    expect($inMetrics['scheduled_out']->format('Y-m-d H:i:s'))->toBe('2026-06-16 06:00:00');
    expect($inMetrics['late_minutes'])->toBe(0);
    expect($inMetrics['status'])->toBe('Normal');

    // Clock out at 06:35 next morning -> 8h30m gross (510m) - 30m break = 480m worked, 30m OT
    $clockOut = Carbon::create(2026, 6, 16, 6, 35, 0, 'UTC');
    $outMetrics = $service->calculateClockOutMetrics($nightShift, $clockIn, $clockOut, $inMetrics['scheduled_out']);

    expect($outMetrics['early_leave_minutes'])->toBe(0);
    expect($outMetrics['worked_minutes'])->toBe(480);
    expect($outMetrics['overtime_minutes'])->toBe(30);
});
