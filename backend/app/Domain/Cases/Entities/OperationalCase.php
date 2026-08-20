<?php

declare(strict_types=1);

namespace App\Domain\Cases\Entities;

use App\Domain\Cases\Enums\CasePriority;
use App\Domain\Cases\Enums\CaseSlaState;
use App\Domain\Cases\Enums\CaseStatus;
use App\Domain\Cases\Events\CaseAssigned;
use App\Domain\Cases\Events\CaseClosed;
use App\Domain\Cases\Events\CaseCreated;
use App\Domain\Cases\Events\CaseEscalated;
use App\Domain\Cases\Events\CaseReopened;
use App\Domain\Cases\Events\CaseResolved;
use App\Domain\Cases\Events\CaseSlaBreached;
use App\Domain\Cases\Events\CaseStarted;
use App\Domain\Cases\Exceptions\CaseAlreadyAssigned;
use App\Domain\Cases\Exceptions\CaseNotAssigned;
use App\Domain\Cases\Exceptions\InvalidCaseTransition;
use App\Domain\Cases\Exceptions\SlaAlreadyBreached;
use App\Domain\Cases\ValueObjects\CaseId;
use App\Domain\Cases\ValueObjects\CaseSla;
use App\Domain\Shared\UserId;
use Carbon\CarbonImmutable;

/**
 * Aggregate root for an operational case. Every state change goes through
 * an explicit method, there is no public setter for status. Reassignment
 * (assignTo) is allowed on any open case except Reopened, which must go
 * through start() first, mirroring the flow of a fresh assignment.
 */
final class OperationalCase
{
    /** @var list<CaseCreated|CaseAssigned|CaseStarted|CaseEscalated|CaseResolved|CaseReopened|CaseClosed|CaseSlaBreached> */
    private array $recordedEvents = [];

    private function __construct(
        private readonly CaseId $id,
        private string $title,
        private string $description,
        private CaseStatus $status,
        private readonly CasePriority $priority,
        private ?UserId $assigneeId,
        private readonly UserId $createdBy,
        private readonly CarbonImmutable $createdAt,
        private CaseSla $sla,
        private ?string $resolution = null,
        private ?string $escalationReason = null,
        private ?CarbonImmutable $resolvedAt = null,
        private ?CarbonImmutable $closedAt = null,
    ) {}

    public static function create(
        CaseId $id,
        string $title,
        string $description,
        CasePriority $priority,
        UserId $createdBy,
        CarbonImmutable $now,
    ): self {
        $case = new self(
            id: $id,
            title: $title,
            description: $description,
            status: CaseStatus::PendingReview,
            priority: $priority,
            assigneeId: null,
            createdBy: $createdBy,
            createdAt: $now,
            sla: new CaseSla($priority, $now),
        );

        $case->recordedEvents[] = new CaseCreated($id, $createdBy, $priority, $now);

        return $case;
    }

    /**
     * Rebuilds a case from persisted state without replaying history. Used
     * exclusively by the Infrastructure mapper, never by application code.
     */
    public static function reconstitute(
        CaseId $id,
        string $title,
        string $description,
        CaseStatus $status,
        CasePriority $priority,
        ?UserId $assigneeId,
        UserId $createdBy,
        CarbonImmutable $createdAt,
        ?CarbonImmutable $slaBreachedAt,
        ?string $resolution,
        ?string $escalationReason,
        ?CarbonImmutable $resolvedAt,
        ?CarbonImmutable $closedAt,
    ): self {
        return new self(
            id: $id,
            title: $title,
            description: $description,
            status: $status,
            priority: $priority,
            assigneeId: $assigneeId,
            createdBy: $createdBy,
            createdAt: $createdAt,
            sla: new CaseSla($priority, $createdAt, $slaBreachedAt),
            resolution: $resolution,
            escalationReason: $escalationReason,
            resolvedAt: $resolvedAt,
            closedAt: $closedAt,
        );
    }

    public function assignTo(UserId $agentId, UserId $assignedBy, CarbonImmutable $now): void
    {
        $reassignable = [
            CaseStatus::PendingReview,
            CaseStatus::Assigned,
            CaseStatus::InProgress,
            CaseStatus::Escalated,
        ];

        if (! in_array($this->status, $reassignable, true)) {
            throw InvalidCaseTransition::forAction($this->id, 'be assigned', $this->status);
        }

        if ($this->assigneeId?->equals($agentId) === true) {
            throw CaseAlreadyAssigned::to($this->id);
        }

        $this->assigneeId = $agentId;

        if ($this->status === CaseStatus::PendingReview) {
            $this->status = CaseStatus::Assigned;
        }

        $this->recordedEvents[] = new CaseAssigned($this->id, $agentId, $assignedBy, $now);
    }

    /**
     * Begins or resumes active work. Valid from Assigned (first start),
     * Escalated (de-escalation back to active work) and Reopened (resuming
     * after a reopen) since all three land the case in InProgress.
     */
    public function start(UserId $startedBy, CarbonImmutable $now): void
    {
        $startable = [CaseStatus::Assigned, CaseStatus::Escalated, CaseStatus::Reopened];

        if (! in_array($this->status, $startable, true)) {
            throw InvalidCaseTransition::forAction($this->id, 'be started', $this->status);
        }

        if ($this->assigneeId === null) {
            throw CaseNotAssigned::forCase($this->id);
        }

        $this->status = CaseStatus::InProgress;
        $this->recordedEvents[] = new CaseStarted($this->id, $startedBy, $now);
    }

    public function escalate(UserId $escalatedBy, string $reason, CarbonImmutable $now): void
    {
        if ($this->status !== CaseStatus::InProgress) {
            throw InvalidCaseTransition::forAction($this->id, 'be escalated', $this->status);
        }

        $this->status = CaseStatus::Escalated;
        $this->escalationReason = $reason;
        $this->recordedEvents[] = new CaseEscalated($this->id, $escalatedBy, $reason, $now);
    }

    public function resolve(UserId $resolvedBy, string $resolution, CarbonImmutable $now): void
    {
        if ($this->status !== CaseStatus::InProgress) {
            throw InvalidCaseTransition::forAction($this->id, 'be resolved', $this->status);
        }

        $this->status = CaseStatus::Resolved;
        $this->resolution = $resolution;
        $this->resolvedAt = $now;
        $this->recordedEvents[] = new CaseResolved($this->id, $resolvedBy, $resolution, $now);
    }

    public function reopen(UserId $reopenedBy, string $reason, CarbonImmutable $now): void
    {
        if ($this->status !== CaseStatus::Resolved) {
            throw InvalidCaseTransition::forAction($this->id, 'be reopened', $this->status);
        }

        $this->status = CaseStatus::Reopened;
        $this->resolvedAt = null;
        $this->recordedEvents[] = new CaseReopened($this->id, $reopenedBy, $reason, $now);
    }

    public function close(UserId $closedBy, CarbonImmutable $now): void
    {
        if ($this->status !== CaseStatus::Resolved) {
            throw InvalidCaseTransition::forAction($this->id, 'be closed', $this->status);
        }

        $this->status = CaseStatus::Closed;
        $this->closedAt = $now;
        $this->recordedEvents[] = new CaseClosed($this->id, $closedBy, $now);
    }

    public function markSlaBreached(CarbonImmutable $at): void
    {
        if ($this->sla->isBreached()) {
            throw SlaAlreadyBreached::forCase($this->id);
        }

        $this->sla = $this->sla->withBreach($at);
        $this->recordedEvents[] = new CaseSlaBreached($this->id, $at);
    }

    public function slaState(CarbonImmutable $now): CaseSlaState
    {
        return $this->sla->state($now, $this->status->isOpen());
    }

    /**
     * @return list<CaseCreated|CaseAssigned|CaseStarted|CaseEscalated|CaseResolved|CaseReopened|CaseClosed|CaseSlaBreached>
     */
    public function pullRecordedEvents(): array
    {
        $events = $this->recordedEvents;
        $this->recordedEvents = [];

        return $events;
    }

    public function id(): CaseId
    {
        return $this->id;
    }

    public function title(): string
    {
        return $this->title;
    }

    public function description(): string
    {
        return $this->description;
    }

    public function status(): CaseStatus
    {
        return $this->status;
    }

    public function priority(): CasePriority
    {
        return $this->priority;
    }

    public function assigneeId(): ?UserId
    {
        return $this->assigneeId;
    }

    public function createdBy(): UserId
    {
        return $this->createdBy;
    }

    public function createdAt(): CarbonImmutable
    {
        return $this->createdAt;
    }

    public function sla(): CaseSla
    {
        return $this->sla;
    }

    public function resolution(): ?string
    {
        return $this->resolution;
    }

    public function escalationReason(): ?string
    {
        return $this->escalationReason;
    }

    public function resolvedAt(): ?CarbonImmutable
    {
        return $this->resolvedAt;
    }

    public function closedAt(): ?CarbonImmutable
    {
        return $this->closedAt;
    }
}
