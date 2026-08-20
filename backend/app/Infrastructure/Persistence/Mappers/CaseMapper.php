<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Mappers;

use App\Domain\Cases\Entities\OperationalCase;
use App\Domain\Cases\Enums\CasePriority;
use App\Domain\Cases\Enums\CaseStatus;
use App\Domain\Cases\ValueObjects\CaseId;
use App\Domain\Shared\UserId;
use App\Infrastructure\Persistence\Eloquent\CaseRecord;

/**
 * Translates between the OperationalCase aggregate and its Eloquent
 * persistence record. Nothing outside this class and the repository
 * adapter should know the two representations exist.
 */
final class CaseMapper
{
    public function toDomain(CaseRecord $record): OperationalCase
    {
        return OperationalCase::reconstitute(
            id: CaseId::fromString($record->id),
            title: $record->title,
            description: $record->description,
            status: CaseStatus::from($record->status),
            priority: CasePriority::from($record->priority),
            assigneeId: $record->assignee_id !== null ? UserId::fromString($record->assignee_id) : null,
            createdBy: UserId::fromString($record->created_by),
            createdAt: $record->created_at,
            slaBreachedAt: $record->sla_breached_at,
            resolution: $record->resolution,
            escalationReason: $record->escalation_reason,
            resolvedAt: $record->resolved_at,
            closedAt: $record->closed_at,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toAttributes(OperationalCase $case): array
    {
        return [
            'id' => $case->id()->toString(),
            'title' => $case->title(),
            'description' => $case->description(),
            'status' => $case->status()->value,
            'priority' => $case->priority()->value,
            'assignee_id' => $case->assigneeId()?->toString(),
            'created_by' => $case->createdBy()->toString(),
            'resolution' => $case->resolution(),
            'escalation_reason' => $case->escalationReason(),
            'sla_due_at' => $case->sla()->deadline(),
            'sla_breached_at' => $case->sla()->breachedAt(),
            'resolved_at' => $case->resolvedAt(),
            'closed_at' => $case->closedAt(),
        ];
    }
}
