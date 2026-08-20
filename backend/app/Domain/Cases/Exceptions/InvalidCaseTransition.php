<?php

declare(strict_types=1);

namespace App\Domain\Cases\Exceptions;

use App\Domain\Cases\Enums\CaseStatus;
use App\Domain\Cases\ValueObjects\CaseId;
use DomainException;

final class InvalidCaseTransition extends DomainException
{
    public static function forAction(CaseId $caseId, string $action, CaseStatus $from): self
    {
        return new self(sprintf(
            'Case %s cannot %s from status "%s".',
            $caseId->toString(),
            $action,
            $from->value,
        ));
    }
}
