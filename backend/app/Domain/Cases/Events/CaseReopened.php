<?php

declare(strict_types=1);

namespace App\Domain\Cases\Events;

use App\Domain\Cases\ValueObjects\CaseId;
use App\Domain\Shared\UserId;
use Carbon\CarbonImmutable;

final class CaseReopened
{
    public function __construct(
        public readonly CaseId $caseId,
        public readonly UserId $reopenedBy,
        public readonly string $reason,
        public readonly CarbonImmutable $occurredAt,
    ) {}
}
