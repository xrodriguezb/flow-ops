<?php

declare(strict_types=1);

namespace App\Application\Cases\Contracts;

use App\Application\Cases\DTOs\CaseFilters;
use App\Domain\Shared\UserId;
use Carbon\CarbonImmutable;

interface CaseExportRepository
{
    public function create(UserId $requestedBy, CaseFilters $filters): string;

    public function markProcessing(string $exportId): void;

    public function markReady(string $exportId, string $filePath, CarbonImmutable $expiresAt): void;

    public function markFailed(string $exportId, string $reason): void;
}
