<?php

declare(strict_types=1);

namespace App\Application\Cases\Commands;

use App\Domain\Cases\Enums\CasePriority;
use App\Domain\Shared\UserId;

final class CreateCaseCommand
{
    public function __construct(
        public readonly string $title,
        public readonly string $description,
        public readonly CasePriority $priority,
        public readonly UserId $createdBy,
    ) {}
}
