<?php

declare(strict_types=1);

namespace App\Domain\Cases\Events;

use App\Domain\Cases\ValueObjects\CaseId;
use Carbon\CarbonImmutable;

final class CaseSlaBreached
{
    public function __construct(
        public readonly CaseId $caseId,
        public readonly CarbonImmutable $occurredAt,
    ) {}
}
