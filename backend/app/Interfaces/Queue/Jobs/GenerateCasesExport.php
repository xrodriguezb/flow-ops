<?php

declare(strict_types=1);

namespace App\Interfaces\Queue\Jobs;

use App\Application\Cases\Contracts\CaseExportRepository;
use App\Application\Cases\DTOs\CaseFilters;
use App\Domain\Cases\Enums\CasePriority;
use App\Domain\Cases\Enums\CaseSlaState;
use App\Domain\Cases\Enums\CaseStatus;
use App\Infrastructure\Persistence\Eloquent\CaseExportRecord;
use App\Infrastructure\Persistence\Eloquent\CaseRecord;
use App\Infrastructure\Persistence\Repositories\EloquentCaseQueryService;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Runs on the exports queue so a large CSV never ties up the request
 * that asked for it. Failure is recorded on the export row itself
 * rather than only in the queue's failed_jobs table, so the requester
 * has somewhere to see what happened.
 */
class GenerateCasesExport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 300;

    public function __construct(public readonly string $exportId) {}

    public function handle(CaseExportRepository $exports): void
    {
        $export = CaseExportRecord::query()->find($this->exportId);

        if ($export === null) {
            return;
        }

        $exports->markProcessing($this->exportId);

        try {
            $path = $this->writeCsv($export);
            $exports->markReady($this->exportId, $path, CarbonImmutable::now()->addDays(7));
        } catch (Throwable $e) {
            $exports->markFailed($this->exportId, $e->getMessage());
            throw $e;
        }
    }

    private function writeCsv(CaseExportRecord $export): string
    {
        $filters = $this->filtersFromExport($export);
        $path = "exports/case-export-{$export->id}.csv";

        $handle = fopen('php://temp', 'w+');
        fputcsv($handle, ['id', 'title', 'status', 'priority', 'assignee_id', 'sla_due_at', 'sla_breached_at', 'created_at']);

        EloquentCaseQueryService::queryMatching($filters)->orderBy('created_at')->chunkById(500, function ($cases) use ($handle): void {
            foreach ($cases as $case) {
                /** @var CaseRecord $case */
                fputcsv($handle, [
                    $case->id,
                    $case->title,
                    $case->status,
                    $case->priority,
                    $case->assignee_id,
                    $case->sla_due_at->toIso8601String(),
                    $case->sla_breached_at?->toIso8601String(),
                    $case->created_at->toIso8601String(),
                ]);
            }
        });

        rewind($handle);
        $contents = stream_get_contents($handle);
        fclose($handle);

        Storage::disk('local')->put($path, $contents);

        return $path;
    }

    private function filtersFromExport(CaseExportRecord $export): CaseFilters
    {
        $filters = $export->filters ?? [];

        return new CaseFilters(
            status: isset($filters['status']) ? CaseStatus::from($filters['status']) : null,
            priority: isset($filters['priority']) ? CasePriority::from($filters['priority']) : null,
            assigneeId: $filters['assignee_id'] ?? null,
            slaState: isset($filters['sla_state']) ? CaseSlaState::from($filters['sla_state']) : null,
            search: $filters['search'] ?? null,
        );
    }
}
