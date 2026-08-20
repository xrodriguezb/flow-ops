<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Infrastructure\Persistence\Eloquent\CaseRecord;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CaseEscalatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly CaseRecord $case) {}

    /**
     * @return list<string>
     */
    public function via(mixed $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(mixed $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Case escalated: {$this->case->title}")
            ->line("Case \"{$this->case->title}\" was escalated and needs attention.")
            ->line("Reason: {$this->case->escalation_reason}")
            ->line("Priority: {$this->case->priority}")
            ->action('View case', url("/cases/{$this->case->id}"));
    }
}
