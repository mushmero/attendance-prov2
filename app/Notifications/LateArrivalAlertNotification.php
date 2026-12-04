<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Attendance;
use App\Models\People;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\SerializesModels;

class LateArrivalAlertNotification extends Notification implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly People $person,
        public readonly Attendance $attendance,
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
        $lateMinutes = (int) ($this->attendance->late_minutes ?? 0);

        return (new MailMessage)
            ->subject('Late Arrival Alert: '.$this->person->fullname)
            ->greeting('Hello,')
            ->line("{$this->person->fullname} ({$this->person->people_no}) clocked in late by {$lateMinutes} minute(s).")
            ->line('Clock-in time: '.($this->attendance->clock_in?->toDateTimeString() ?? 'N/A'))
            ->action('View Attendances', route('attendances'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        $lateMinutes = (int) ($this->attendance->late_minutes ?? 0);

        return [
            'type' => 'late_arrival',
            'title' => 'Late Arrival: '.$this->person->fullname,
            'message' => "{$this->person->fullname} ({$this->person->people_no}) clocked in late ({$lateMinutes} min).",
            'people_id' => $this->person->id,
            'people_no' => $this->person->people_no,
            'attendance_id' => $this->attendance->id,
            'late_minutes' => $lateMinutes,
            'clock_in' => $this->attendance->clock_in?->toIso8601String(),
            'url' => route('attendances'),
        ];
    }
}
