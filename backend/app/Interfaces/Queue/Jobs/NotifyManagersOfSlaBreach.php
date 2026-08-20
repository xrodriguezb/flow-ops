<?php

declare(strict_types=1);

namespace App\Interfaces\Queue\Jobs;

use App\Domain\Users\Enums\UserRole;
use App\Infrastructure\Persistence\Eloquent\CaseRecord;
use App\Infrastructure\Persistence\Eloquent\UserRecord;
use App\Notifications\CaseSlaBreachedNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Notification;

class NotifyManagersOfSlaBreach implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $uniqueFor = 3600;

    public function __construct(
        public readonly string $outboxMessageId,
        public readonly string $caseId,
    ) {}

    public function uniqueId(): string
    {
        return $this->outboxMessageId;
    }

    public function handle(): void
    {
        $case = CaseRecord::query()->find($this->caseId);

        if ($case === null) {
            return;
        }

        $managers = UserRecord::query()->whereIn('role', [UserRole::Manager, UserRole::Admin])->get();

        Notification::send($managers, new CaseSlaBreachedNotification($case));
    }
}
