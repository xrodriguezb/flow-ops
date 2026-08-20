<?php

declare(strict_types=1);

namespace App\Application\Cases\Commands;

use App\Domain\Cases\ValueObjects\CaseId;
use App\Domain\Shared\UserId;

final class ResolveCaseCommand
{
    public function __construct(
        public readonly CaseId $caseId,
        public readonly UserId $resolvedBy,
        public readonly string $resolution,
    ) {}
}
