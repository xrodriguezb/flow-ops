<?php

declare(strict_types=1);

namespace App\Domain\Cases\Exceptions;

use App\Domain\Cases\ValueObjects\CaseId;
use DomainException;

final class CaseNotAssigned extends DomainException
{
    public static function forCase(CaseId $caseId): self
    {
        return new self(sprintf('Case %s cannot be started without an assignee.', $caseId->toString()));
    }
}
