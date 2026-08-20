<?php

declare(strict_types=1);

namespace App\Application\Cases\DTOs;

use App\Domain\Cases\Enums\CasePriority;
use App\Domain\Cases\Enums\CaseSlaState;
use App\Domain\Cases\Enums\CaseStatus;
use Carbon\CarbonImmutable;

final class CaseListItem
{
    public function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly CaseStatus $status,
        public readonly CasePriority $priority,
        public readonly ?string $assigneeId,
        public readonly ?string $assigneeName,
        public readonly CarbonImmutable $slaDueAt,
        public readonly CaseSlaState $slaState,
        public readonly int $slaRemainingSeconds,
        public readonly CarbonImmutable $createdAt,
    ) {}
}
