<?php

declare(strict_types=1);

namespace App\Interfaces\Console\Commands;

use App\Infrastructure\Persistence\Eloquent\OutboxMessageRecord;
use App\Interfaces\Queue\Jobs\NotifyManagersOfEscalation;
use App\Interfaces\Queue\Jobs\NotifyManagersOfSlaBreach;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * The outbox processor. Domain code only ever writes a row to
 * outbox_messages inside the same transaction as the state change; this
 * command is the separate step that turns each unprocessed row into a
 * real queued job. Delivery here is at-least-once: a row is marked
 * processed once it has been handed to the queue, retries beyond that
 * point are the job's own responsibility (tries/backoff), not the
 * outbox's.
 */
class ProcessOutboxMessages extends Command
{
    protected $signature = 'outbox:process {--limit=50}';

    protected $description = 'Dispatch queued jobs for unprocessed transactional outbox messages.';

    public function handle(): int
    {
        $now = CarbonImmutable::now();

        $messages = OutboxMessageRecord::query()
            ->whereNull('processed_at')
            ->where('available_at', '<=', $now)
            ->orderBy('created_at')
            ->limit((int) $this->option('limit'))
            ->get();

        foreach ($messages as $message) {
            $this->dispatchFor($message);
        }

        $this->info("Processed {$messages->count()} outbox message(s).");

        return self::SUCCESS;
    }

    private function dispatchFor(OutboxMessageRecord $message): void
    {
        try {
            match ($message->event_type) {
                'case.escalated' => NotifyManagersOfEscalation::dispatch($message->id, $message->aggregate_id)
                    ->onQueue('notifications'),
                'case.sla_breached' => NotifyManagersOfSlaBreach::dispatch($message->id, $message->aggregate_id)
                    ->onQueue('notifications'),
                default => null,
            };

            $message->forceFill([
                'processed_at' => CarbonImmutable::now(),
                'attempts' => $message->attempts + 1,
            ])->save();
        } catch (\Throwable $e) {
            $message->forceFill([
                'attempts' => $message->attempts + 1,
                'last_error' => $e->getMessage(),
            ])->save();

            Log::error('Failed to dispatch outbox message', [
                'outbox_message_id' => $message->id,
                'event_type' => $message->event_type,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
