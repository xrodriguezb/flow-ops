<?php

declare(strict_types=1);

namespace App\Infrastructure\Messaging;

use App\Application\Cases\Contracts\CaseEventPublisher;
use App\Domain\Cases\Events\CaseAssigned;
use App\Domain\Cases\Events\CaseClosed;
use App\Domain\Cases\Events\CaseCreated;
use App\Domain\Cases\Events\CaseEscalated;
use App\Domain\Cases\Events\CaseReopened;
use App\Domain\Cases\Events\CaseResolved;
use App\Domain\Cases\Events\CaseSlaBreached;
use App\Domain\Cases\Events\CaseStarted;
use App\Infrastructure\Persistence\Eloquent\CaseActivityRecord;
use App\Infrastructure\Persistence\Eloquent\OutboxMessageRecord;
use InvalidArgumentException;

/**
 * Turns a batch of case domain events into two side effects that must land
 * atomically with the state change: a human readable activity entry, and a
 * transactional outbox row for whatever needs to react asynchronously.
 */
final class EloquentCaseEventPublisher implements CaseEventPublisher
{
    /**
     * @param  list<CaseCreated|CaseAssigned|CaseStarted|CaseEscalated|CaseResolved|CaseReopened|CaseClosed|CaseSlaBreached>  $events
     */
    public function publish(array $events): void
    {
        foreach ($events as $event) {
            $caseId = $event->caseId->toString();

            CaseActivityRecord::query()->create([
                'case_id' => $caseId,
                'actor_id' => $this->actorId($event),
                'type' => $this->eventType($event),
                'description' => $this->description($event),
                'context' => $this->context($event),
                'created_at' => $event->occurredAt,
            ]);

            OutboxMessageRecord::query()->create([
                'aggregate_type' => 'case',
                'aggregate_id' => $caseId,
                'event_type' => $this->eventType($event),
                'payload' => $this->context($event) + ['case_id' => $caseId],
                'available_at' => $event->occurredAt,
            ]);
        }
    }

    private function actorId(object $event): ?string
    {
        return match (true) {
            $event instanceof CaseCreated => $event->createdBy->toString(),
            $event instanceof CaseAssigned => $event->assignedBy->toString(),
            $event instanceof CaseStarted => $event->startedBy->toString(),
            $event instanceof CaseEscalated => $event->escalatedBy->toString(),
            $event instanceof CaseResolved => $event->resolvedBy->toString(),
            $event instanceof CaseReopened => $event->reopenedBy->toString(),
            $event instanceof CaseClosed => $event->closedBy->toString(),
            $event instanceof CaseSlaBreached => null,
            default => throw new InvalidArgumentException('Unsupported case event: '.$event::class),
        };
    }

    private function eventType(object $event): string
    {
        return match (true) {
            $event instanceof CaseCreated => 'case.created',
            $event instanceof CaseAssigned => 'case.assigned',
            $event instanceof CaseStarted => 'case.started',
            $event instanceof CaseEscalated => 'case.escalated',
            $event instanceof CaseResolved => 'case.resolved',
            $event instanceof CaseReopened => 'case.reopened',
            $event instanceof CaseClosed => 'case.closed',
            $event instanceof CaseSlaBreached => 'case.sla_breached',
            default => throw new InvalidArgumentException('Unsupported case event: '.$event::class),
        };
    }

    private function description(object $event): string
    {
        return match (true) {
            $event instanceof CaseCreated => 'Case created.',
            $event instanceof CaseAssigned => 'Case assigned.',
            $event instanceof CaseStarted => 'Work started on the case.',
            $event instanceof CaseEscalated => 'Case escalated: '.$event->reason,
            $event instanceof CaseResolved => 'Case resolved.',
            $event instanceof CaseReopened => 'Case reopened: '.$event->reason,
            $event instanceof CaseClosed => 'Case closed.',
            $event instanceof CaseSlaBreached => 'SLA breached.',
            default => throw new InvalidArgumentException('Unsupported case event: '.$event::class),
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function context(object $event): array
    {
        return match (true) {
            $event instanceof CaseAssigned => ['assignee_id' => $event->assigneeId->toString()],
            $event instanceof CaseEscalated => ['reason' => $event->reason],
            $event instanceof CaseResolved => ['resolution' => $event->resolution],
            $event instanceof CaseReopened => ['reason' => $event->reason],
            default => [],
        };
    }
}
