<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\DailyReconciliationService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class ReconcileDailyAttendance extends Command
{
    /**
     * @var string
     */
    protected $signature = 'attendance:reconcile-daily {--date= : Target date (YYYY-MM-DD), defaults to today}';

    /**
     * @var string
     */
    protected $description = 'Mark open punches past shift window as Incomplete and create Absent/On Leave records for scheduled staff';

    public function handle(DailyReconciliationService $reconciliationService): int
    {
        $dateOption = $this->option('date');
        $date = is_string($dateOption) && trim($dateOption) !== ''
            ? Carbon::parse($dateOption)
            : Carbon::today();

        $summary = $reconciliationService->reconcile($date);

        $this->info(sprintf(
            'Reconciliation complete for %s: %d incomplete, %d on leave, %d absent, %d holiday skipped, %d non-workday skipped.',
            $date->toDateString(),
            $summary['incomplete'],
            $summary['on_leave'],
            $summary['absent'],
            $summary['skipped_holiday'],
            $summary['skipped_non_workday'],
        ));

        return self::SUCCESS;
    }
}
