<?php

declare(strict_types=1);

namespace App\Application\Cases\Commands;

use App\Application\Cases\DTOs\CaseFilters;
use App\Domain\Shared\UserId;

final class RequestCaseExportCommand
{
    public function __construct(
        public readonly UserId $requestedBy,
        public readonly CaseFilters $filters,
    ) {}
}
