<?php

declare(strict_types=1);

namespace App\Application\Cases\Commands;

use App\Domain\Cases\ValueObjects\CaseId;
use App\Domain\Shared\UserId;

final class EscalateCaseCommand
{
    public function __construct(
        public readonly CaseId $caseId,
        public readonly UserId $escalatedBy,
        public readonly string $reason,
    ) {}
}
