<?php

declare(strict_types=1);

namespace App\Http\Controllers\Module;

use App\Http\Controllers\Controller;
use App\Models\Device;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SystemHealthController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $dbStatus = 'ok';
        try {
            DB::select('SELECT 1');
        } catch (\Throwable) {
            $dbStatus = 'error';
        }

        $cacheStatus = 'ok';
        try {
            Cache::put('system_health_probe', 'ok', 10);
            if (Cache::get('system_health_probe') !== 'ok') {
                $cacheStatus = 'error';
            }
        } catch (\Throwable) {
            $cacheStatus = 'error';
        }

        $failedJobsCount = 0;
        try {
            $failedJobsCount = DB::table('failed_jobs')->count();
        } catch (\Throwable) {
            $failedJobsCount = -1;
        }

        $pendingJobsCount = 0;
        try {
            $pendingJobsCount = DB::table('jobs')->count();
        } catch (\Throwable) {
            $pendingJobsCount = -1;
        }

        $thresholdMinutes = (int) config('compliance.device_offline_threshold_minutes', 15);
        $cutoff = now()->subMinutes($thresholdMinutes);
        $offlineDevicesCount = Device::query()
            ->where('is_active', true)
            ->where(static function ($query) use ($cutoff): void {
                $query->whereNull('last_heartbeat_at')
                    ->orWhere('last_heartbeat_at', '<', $cutoff);
            })
            ->count();

        $isHealthy = $dbStatus === 'ok' && $cacheStatus === 'ok';

        $health = [
            'status' => $isHealthy ? 'healthy' : 'degraded',
            'database' => $dbStatus,
            'cache' => $cacheStatus,
            'failed_jobs' => $failedJobsCount,
            'pending_jobs' => $pendingJobsCount,
            'offline_devices' => $offlineDevicesCount,
            'offline_threshold_minutes' => $thresholdMinutes,
            'app_timezone' => (string) config('app.timezone', 'UTC'),
            'queue_connection' => (string) config('queue.default', 'sync'),
            'log_channel' => (string) config('logging.default', 'stack'),
        ];

        if ($request->expectsJson()) {
            return response()->json($health, $isHealthy ? 200 : 503);
        }

        return view('modules.system_health.index', [
            'title' => 'System Health',
            'health' => $health,
        ]);
    }
}
