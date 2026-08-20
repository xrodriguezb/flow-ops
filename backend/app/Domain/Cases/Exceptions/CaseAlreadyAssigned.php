<?php

declare(strict_types=1);

namespace App\Domain\Cases\Exceptions;

use App\Domain\Cases\ValueObjects\CaseId;
use DomainException;

final class CaseAlreadyAssigned extends DomainException
{
    public static function to(CaseId $caseId): self
    {
        return new self(sprintf('Case %s is already assigned to this agent.', $caseId->toString()));
    }
}
