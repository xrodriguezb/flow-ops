<?php

declare(strict_types=1);

namespace App\Application\Cases\Contracts;

use App\Application\Cases\DTOs\CaseDetail;
use App\Application\Cases\DTOs\CaseFilters;
use App\Application\Cases\DTOs\CaseListItem;
use App\Domain\Cases\ValueObjects\CaseId;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Read side of the case use cases. Deliberately bypasses the domain
 * aggregate: paginated listings do not need to enforce invariants, only
 * commands go through OperationalCase and CaseRepository.
 */
interface CaseQueryService
{
    public function find(CaseId $id): ?CaseDetail;

    /**
     * @return LengthAwarePaginator<int, CaseListItem>
     */
    public function search(CaseFilters $filters): LengthAwarePaginator;
}
