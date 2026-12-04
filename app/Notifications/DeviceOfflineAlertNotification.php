<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Device;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\SerializesModels;

class DeviceOfflineAlertNotification extends Notification implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Device $device,
        public readonly int $thresholdMinutes,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $lastSeen = $this->device->last_heartbeat_at?->toDateTimeString() ?? 'Never';

        return (new MailMessage)
            ->subject("Device Offline Alert: {$this->device->name}")
            ->greeting('Hello,')
            ->line("Hardware terminal {$this->device->name} ({$this->device->device_uid}) has not reported a heartbeat within {$this->thresholdMinutes} minute(s).")
            ->line("Last heartbeat: {$lastSeen}")
            ->action('Inspect Device', route('devices.show', $this->device->id));
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'device_offline',
            'title' => "Device Offline: {$this->device->name}",
            'message' => "Terminal {$this->device->name} ({$this->device->device_uid}) missed heartbeat (> {$this->thresholdMinutes} min).",
            'device_id' => $this->device->id,
            'device_uid' => $this->device->device_uid,
            'device_name' => $this->device->name,
            'location' => $this->device->location,
            'last_heartbeat_at' => $this->device->last_heartbeat_at?->toIso8601String(),
            'threshold_minutes' => $this->thresholdMinutes,
            'url' => route('devices.show', $this->device->id),
        ];
    }
}
