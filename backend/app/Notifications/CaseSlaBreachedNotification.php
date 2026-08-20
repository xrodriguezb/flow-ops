<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Infrastructure\Persistence\Eloquent\CaseRecord;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CaseSlaBreachedNotification extends Notification implements ShouldQueue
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
            ->subject("SLA breached: {$this->case->title}")
            ->line("Case \"{$this->case->title}\" has breached its SLA deadline.")
            ->line("Priority: {$this->case->priority}")
            ->action('View case', url("/cases/{$this->case->id}"));
    }
}
