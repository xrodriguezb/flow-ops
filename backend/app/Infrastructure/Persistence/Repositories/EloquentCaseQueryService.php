<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Application\Cases\Contracts\CaseQueryService;
use App\Application\Cases\DTOs\CaseDetail;
use App\Application\Cases\DTOs\CaseFilters;
use App\Application\Cases\DTOs\CaseListItem;
use App\Domain\Cases\Enums\CasePriority;
use App\Domain\Cases\Enums\CaseSlaState;
use App\Domain\Cases\Enums\CaseStatus;
use App\Domain\Cases\ValueObjects\CaseId;
use App\Domain\Cases\ValueObjects\CaseSla;
use App\Infrastructure\Persistence\Eloquent\CaseRecord;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator as LengthAwarePaginatorContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;

final class EloquentCaseQueryService implements CaseQueryService
{
    public function find(CaseId $id): ?CaseDetail
    {
        $record = CaseRecord::query()
            ->with(['assignee', 'creator'])
            ->find($id->toString());

        return $record !== null ? $this->toDetail($record) : null;
    }

    /**
     * Shared filter builder used by both the paginated listing and the
     * export job, which needs the same criteria without pagination.
     *
     * @return Builder<CaseRecord>
     */
    public static function queryMatching(CaseFilters $filters): Builder
    {
        $query = CaseRecord::query();

        if ($filters->status !== null) {
            $query->where('status', $filters->status->value);
        }

        if ($filters->priority !== null) {
            $query->where('priority', $filters->priority->value);
        }

        if ($filters->assigneeId !== null) {
            $query->where('assignee_id', $filters->assigneeId);
        }

        if ($filters->search !== null && $filters->search !== '') {
            $query->where('title', 'ilike', '%'.$filters->search.'%');
        }

        if ($filters->slaState !== null) {
            self::applySlaStateFilter($query, $filters->slaState);
        }

        return $query;
    }

    public function search(CaseFilters $filters): LengthAwarePaginatorContract
    {
        $query = self::queryMatching($filters)->with(['assignee']);

        $this->applySort($query, $filters->sort);

        $paginator = $query->paginate($filters->perPage, page: $filters->page);

        $items = $paginator->getCollection()->map(fn (CaseRecord $record): CaseListItem => $this->toListItem($record));

        return new LengthAwarePaginator(
            $items,
            $paginator->total(),
            $paginator->perPage(),
            $paginator->currentPage(),
            ['path' => Paginator::resolveCurrentPath()],
        );
    }

    public function idsPastSlaDeadline(CarbonImmutable $asOf): array
    {
        $openStatuses = ['pending_review', 'assigned', 'in_progress', 'escalated', 'reopened'];

        $ids = CaseRecord::query()
            ->whereIn('status', $openStatuses)
            ->whereNull('sla_breached_at')
            ->where('sla_due_at', '<=', $asOf)
            ->pluck('id');

        return $ids->map(static fn (mixed $id): string => (string) $id)->values()->all();
    }

    /**
     * @param  Builder<CaseRecord>  $query
     */
    private static function applySlaStateFilter(Builder $query, CaseSlaState $state): void
    {
        $openStatuses = ['pending_review', 'assigned', 'in_progress', 'escalated', 'reopened'];

        match ($state) {
            CaseSlaState::Breached => $query->where(function (Builder $q) use ($openStatuses): void {
                $q->whereNotNull('sla_breached_at')
                    ->orWhere(function (Builder $q) use ($openStatuses): void {
                        $q->whereIn('status', $openStatuses)->where('sla_due_at', '<=', CarbonImmutable::now());
                    });
            }),
            CaseSlaState::Met => $query->whereNotIn('status', $openStatuses)->whereNull('sla_breached_at'),
            CaseSlaState::AtRisk => $query->whereIn('status', $openStatuses)
                ->whereNull('sla_breached_at')
                ->where('sla_due_at', '>', CarbonImmutable::now())
                ->whereRaw(
                    'EXTRACT(EPOCH FROM (sla_due_at - ?)) <= EXTRACT(EPOCH FROM (sla_due_at - created_at)) * 0.25',
                    [CarbonImmutable::now()->toDateTimeString()],
                ),
            CaseSlaState::OnTrack => $query->whereIn('status', $openStatuses)
                ->whereNull('sla_breached_at')
                ->where('sla_due_at', '>', CarbonImmutable::now())
                ->whereRaw(
                    'EXTRACT(EPOCH FROM (sla_due_at - ?)) > EXTRACT(EPOCH FROM (sla_due_at - created_at)) * 0.25',
                    [CarbonImmutable::now()->toDateTimeString()],
                ),
        };
    }

    /**
     * @param  Builder<CaseRecord>  $query
     */
    private function applySort(Builder $query, string $sort): void
    {
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');

        $sortable = ['created_at', 'sla_due_at', 'priority', 'status', 'title'];

        if (! in_array($column, $sortable, true)) {
            $column = 'created_at';
        }

        $query->orderBy($column, $direction);
    }

    private function toListItem(CaseRecord $record): CaseListItem
    {
        $sla = $this->sla($record);
        $now = CarbonImmutable::now();

        return new CaseListItem(
            id: $record->id,
            title: $record->title,
            status: CaseStatus::from($record->status),
            priority: CasePriority::from($record->priority),
            assigneeId: $record->assignee_id,
            assigneeName: $record->assignee?->name,
            slaDueAt: $sla->deadline(),
            slaState: $sla->state($now, $this->isOpen($record->status)),
            slaRemainingSeconds: $sla->remainingSeconds($now),
            createdAt: $record->created_at,
        );
    }

    private function toDetail(CaseRecord $record): CaseDetail
    {
        $sla = $this->sla($record);
        $now = CarbonImmutable::now();

        return new CaseDetail(
            id: $record->id,
            title: $record->title,
            description: $record->description,
            status: CaseStatus::from($record->status),
            priority: CasePriority::from($record->priority),
            assigneeId: $record->assignee_id,
            assigneeName: $record->assignee?->name,
            createdById: $record->created_by,
            createdByName: $record->creator->name,
            resolution: $record->resolution,
            escalationReason: $record->escalation_reason,
            slaDueAt: $sla->deadline(),
            slaState: $sla->state($now, $this->isOpen($record->status)),
            slaRemainingSeconds: $sla->remainingSeconds($now),
            slaBreachedAt: $record->sla_breached_at,
            createdAt: $record->created_at,
            resolvedAt: $record->resolved_at,
            closedAt: $record->closed_at,
        );
    }

    private function isOpen(string $status): bool
    {
        return CaseStatus::from($status)->isOpen();
    }

    private function sla(CaseRecord $record): CaseSla
    {
        return new CaseSla(
            CasePriority::from($record->priority),
            $record->created_at,
            $record->sla_breached_at,
        );
    }
}
