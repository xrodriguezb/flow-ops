<?php

declare(strict_types=1);

namespace App\Application\Cases\DTOs;

use App\Domain\Cases\Enums\CasePriority;
use App\Domain\Cases\Enums\CaseSlaState;
use App\Domain\Cases\Enums\CaseStatus;

final class CaseFilters
{
    public function __construct(
        public readonly ?CaseStatus $status = null,
        public readonly ?CasePriority $priority = null,
        public readonly ?string $assigneeId = null,
        public readonly ?CaseSlaState $slaState = null,
        public readonly ?string $search = null,
        public readonly string $sort = '-created_at',
        public readonly int $page = 1,
        public readonly int $perPage = 25,
    ) {}
}
