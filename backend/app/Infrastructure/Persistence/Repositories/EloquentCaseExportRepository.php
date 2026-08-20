<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Application\Cases\Contracts\CaseExportRepository;
use App\Application\Cases\DTOs\CaseFilters;
use App\Domain\Shared\UserId;
use App\Infrastructure\Persistence\Eloquent\CaseExportRecord;
use Carbon\CarbonImmutable;

final class EloquentCaseExportRepository implements CaseExportRepository
{
    public function create(UserId $requestedBy, CaseFilters $filters): string
    {
        $export = CaseExportRecord::query()->create([
            'requested_by' => $requestedBy->toString(),
            'status' => 'pending',
            'filters' => [
                'status' => $filters->status?->value,
                'priority' => $filters->priority?->value,
                'assignee_id' => $filters->assigneeId,
                'sla_state' => $filters->slaState?->value,
                'search' => $filters->search,
            ],
        ]);

        return $export->id;
    }

    public function markProcessing(string $exportId): void
    {
        CaseExportRecord::query()->whereKey($exportId)->update(['status' => 'processing']);
    }

    public function markReady(string $exportId, string $filePath, CarbonImmutable $expiresAt): void
    {
        CaseExportRecord::query()->whereKey($exportId)->update([
            'status' => 'ready',
            'file_path' => $filePath,
            'expires_at' => $expiresAt,
        ]);
    }

    public function markFailed(string $exportId, string $reason): void
    {
        CaseExportRecord::query()->whereKey($exportId)->update([
            'status' => 'failed',
            'failure_reason' => $reason,
        ]);
    }
}
