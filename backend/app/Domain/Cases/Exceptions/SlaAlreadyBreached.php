<?php

declare(strict_types=1);

namespace App\Domain\Cases\Exceptions;

use App\Domain\Cases\ValueObjects\CaseId;
use DomainException;

final class SlaAlreadyBreached extends DomainException
{
    public static function forCase(CaseId $caseId): self
    {
        return new self(sprintf('Case %s has already been marked as SLA breached.', $caseId->toString()));
    }
}
