<?php

declare(strict_types=1);

namespace App\Application\Cases\Handlers;

use App\Application\Cases\Contracts\CaseEventPublisher;
use App\Application\Cases\Contracts\CaseQueryService;
use App\Application\Shared\Contracts\TransactionManager;
use App\Domain\Cases\Contracts\CaseRepository;
use App\Domain\Cases\Exceptions\SlaAlreadyBreached;
use App\Domain\Cases\ValueObjects\CaseId;
use Carbon\CarbonImmutable;

/**
 * Runs on a schedule (see routes/console.php). Each case is breached in
 * its own transaction so one failure does not roll back the rest of the
 * batch, and a case already breached by a concurrent run is skipped
 * rather than treated as an error.
 */
final class DetectSlaBreaches
{
    public function __construct(
        private readonly CaseQueryService $queryService,
        private readonly CaseRepository $cases,
        private readonly CaseEventPublisher $events,
        private readonly TransactionManager $transactions,
    ) {}

    public function handle(CarbonImmutable $now): int
    {
        $breached = 0;

        foreach ($this->queryService->idsPastSlaDeadline($now) as $id) {
            $wasBreached = $this->transactions->run(function () use ($id, $now): bool {
                $case = $this->cases->get(CaseId::fromString($id));

                try {
                    $case->markSlaBreached($now);
                } catch (SlaAlreadyBreached) {
                    return false;
                }

                $this->cases->save($case);
                $this->events->publish($case->pullRecordedEvents());

                return true;
            });

            if ($wasBreached) {
                $breached++;
            }
        }

        return $breached;
    }
}
