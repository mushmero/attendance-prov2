<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\SerializesModels;

class WorkflowStatusNotification extends Notification implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $workflowType,
        public readonly int $recordId,
        public readonly string $status,
        public readonly string $employeeName,
        public readonly ?string $summary = null,
        public readonly ?string $reviewNotes = null,
        public readonly ?string $actionUrl = null,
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
        $label = $this->workflowType === 'leave' ? 'Leave Request' : 'Attendance Regularization';
        $statusLabel = ucfirst($this->status);

        $mail = (new MailMessage)
            ->subject("{$label} {$statusLabel}: {$this->employeeName}")
            ->greeting('Hello,')
            ->line("{$label} #{$this->recordId} for {$this->employeeName} is now {$statusLabel}.");

        if ($this->summary !== null && $this->summary !== '') {
            $mail->line($this->summary);
        }

        if ($this->reviewNotes !== null && $this->reviewNotes !== '') {
            $mail->line('Reviewer Notes: '.$this->reviewNotes);
        }

        if ($this->actionUrl !== null && $this->actionUrl !== '') {
            $mail->action('View Details', $this->actionUrl);
        }

        return $mail;
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        $label = $this->workflowType === 'leave' ? 'Leave Request' : 'Attendance Regularization';
        $statusLabel = ucfirst($this->status);

        return [
            'type' => 'workflow_status',
            'workflow_type' => $this->workflowType,
            'record_id' => $this->recordId,
            'status' => $this->status,
            'title' => "{$label} {$statusLabel}",
            'message' => $this->summary
                ? "{$label} #{$this->recordId} ({$this->employeeName}) {$statusLabel}: {$this->summary}"
                : "{$label} #{$this->recordId} ({$this->employeeName}) has been {$this->status}.",
            'review_notes' => $this->reviewNotes,
            'url' => $this->actionUrl,
        ];
    }
}
