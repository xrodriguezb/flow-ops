<?php

declare(strict_types=1);

namespace App\Application\Cases\DTOs;

use App\Domain\Cases\Enums\CasePriority;
use App\Domain\Cases\Enums\CaseSlaState;
use App\Domain\Cases\Enums\CaseStatus;
use Carbon\CarbonImmutable;

final class CaseDetail
{
    public function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly string $description,
        public readonly CaseStatus $status,
        public readonly CasePriority $priority,
        public readonly ?string $assigneeId,
        public readonly ?string $assigneeName,
        public readonly string $createdById,
        public readonly string $createdByName,
        public readonly ?string $resolution,
        public readonly ?string $escalationReason,
        public readonly CarbonImmutable $slaDueAt,
        public readonly CaseSlaState $slaState,
        public readonly int $slaRemainingSeconds,
        public readonly ?CarbonImmutable $slaBreachedAt,
        public readonly CarbonImmutable $createdAt,
        public readonly ?CarbonImmutable $resolvedAt,
        public readonly ?CarbonImmutable $closedAt,
    ) {}
}
