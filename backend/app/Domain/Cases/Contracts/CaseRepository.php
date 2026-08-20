<?php

declare(strict_types=1);

namespace App\Domain\Cases\Contracts;

use App\Domain\Cases\Entities\OperationalCase;
use App\Domain\Cases\Exceptions\CaseNotFound;
use App\Domain\Cases\ValueObjects\CaseId;

interface CaseRepository
{
    /**
     * @throws CaseNotFound
     */
    public function get(CaseId $id): OperationalCase;

    public function save(OperationalCase $case): void;
}
