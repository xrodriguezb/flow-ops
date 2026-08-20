<?php

declare(strict_types=1);

namespace App\Domain\Cases\Events;

use App\Domain\Cases\Enums\CasePriority;
use App\Domain\Cases\ValueObjects\CaseId;
use App\Domain\Shared\UserId;
use Carbon\CarbonImmutable;

final class CaseCreated
{
    public function __construct(
        public readonly CaseId $caseId,
        public readonly UserId $createdBy,
        public readonly CasePriority $priority,
        public readonly CarbonImmutable $occurredAt,
    ) {}
}
