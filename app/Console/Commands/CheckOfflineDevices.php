<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Device;
use App\Notifications\DeviceOfflineAlertNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class CheckOfflineDevices extends Command
{
    /**
     * @var string
     */
    protected $signature = 'devices:check-offline {--minutes= : Override offline threshold in minutes}';

    /**
     * @var string
     */
    protected $description = 'Check active hardware devices for missed heartbeats and alert device owners.';

    public function handle(): int
    {
        $thresholdMinutes = (int) ($this->option('minutes') ?: config('compliance.device_offline_threshold_minutes', 15));
        $offlineCount = 0;

        $devices = Device::query()
            ->with('user')
            ->where('is_active', true)
            ->get();

        foreach ($devices as $device) {
            $cacheKey = "device_offline_alerted:{$device->id}";

            if ($device->isOnline($thresholdMinutes)) {
                Cache::forget($cacheKey);

                continue;
            }

            $offlineCount++;

            if ($device->user !== null && ! Cache::has($cacheKey)) {
                try {
                    $device->user->notify(new DeviceOfflineAlertNotification($device, $thresholdMinutes));
                    Cache::put($cacheKey, true, now()->addHours(6));
                } catch (\Throwable $e) {
                    Log::warning('Failed to dispatch device offline notification.', [
                        'device_id' => $device->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        $this->info("Checked {$devices->count()} active device(s); {$offlineCount} offline.");

        return self::SUCCESS;
    }
}
