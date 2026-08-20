<?php

declare(strict_types=1);

namespace App\Domain\Cases\Exceptions;

use App\Domain\Cases\ValueObjects\CaseId;
use DomainException;

final class CaseNotFound extends DomainException
{
    public static function withId(CaseId $id): self
    {
        return new self(sprintf('Case %s was not found.', $id->toString()));
    }
}
