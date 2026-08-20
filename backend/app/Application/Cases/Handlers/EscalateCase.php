<?php

declare(strict_types=1);

namespace App\Application\Cases\Handlers;

use App\Application\Cases\Commands\EscalateCaseCommand;
use App\Application\Cases\Contracts\CaseEventPublisher;
use App\Application\Shared\Contracts\TransactionManager;
use App\Domain\Cases\Contracts\CaseRepository;
use Carbon\CarbonImmutable;

final class EscalateCase
{
    public function __construct(
        private readonly CaseRepository $cases,
        private readonly CaseEventPublisher $events,
        private readonly TransactionManager $transactions,
    ) {}

    public function handle(EscalateCaseCommand $command): void
    {
        $this->transactions->run(function () use ($command): void {
            $case = $this->cases->get($command->caseId);

            $case->escalate($command->escalatedBy, $command->reason, CarbonImmutable::now());

            $this->cases->save($case);
            $this->events->publish($case->pullRecordedEvents());
        });
    }
}
