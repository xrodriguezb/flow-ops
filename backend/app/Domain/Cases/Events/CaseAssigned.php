<?php

declare(strict_types=1);

namespace App\Domain\Cases\Events;

use App\Domain\Cases\ValueObjects\CaseId;
use App\Domain\Shared\UserId;
use Carbon\CarbonImmutable;

final class CaseAssigned
{
    public function __construct(
        public readonly CaseId $caseId,
        public readonly UserId $assigneeId,
        public readonly UserId $assignedBy,
        public readonly CarbonImmutable $occurredAt,
    ) {}
}
