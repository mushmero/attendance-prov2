<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Attendance;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Spatie\Activitylog\Models\Activity;

class PruneComplianceRecords extends Command
{
    /**
     * @var string
     */
    protected $signature = 'compliance:prune-records';

    /**
     * @var string
     */
    protected $description = 'Prune expired activity logs and raw attendance device metadata per retention policy.';

    public function handle(): int
    {
        $activityDays = max(1, (int) config('compliance.activity_log_retention_days', 365));
        $metadataDays = max(1, (int) config('compliance.device_metadata_retention_days', 180));

        $activityCutoff = Carbon::now()->subDays($activityDays);
        $metadataCutoff = Carbon::now()->subDays($metadataDays);

        $deletedLogs = Activity::query()
            ->where('created_at', '<', $activityCutoff)
            ->delete();

        $clearedMetadata = Attendance::query()
            ->where('created_at', '<', $metadataCutoff)
            ->whereNotNull('metadata')
            ->update(['metadata' => null]);

        Log::info('Compliance retention pruning completed.', [
            'deleted_activity_logs' => $deletedLogs,
            'cleared_attendance_metadata' => $clearedMetadata,
            'activity_cutoff' => $activityCutoff->toIso8601String(),
            'metadata_cutoff' => $metadataCutoff->toIso8601String(),
        ]);

        $this->info("Pruned {$deletedLogs} activity log(s) and cleared metadata on {$clearedMetadata} attendance row(s).");

        return self::SUCCESS;
    }
}
