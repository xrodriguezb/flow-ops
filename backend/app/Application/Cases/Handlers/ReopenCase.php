<?php

declare(strict_types=1);

namespace App\Application\Cases\Handlers;

use App\Application\Cases\Commands\ReopenCaseCommand;
use App\Application\Cases\Contracts\CaseEventPublisher;
use App\Application\Shared\Contracts\TransactionManager;
use App\Domain\Cases\Contracts\CaseRepository;
use Carbon\CarbonImmutable;

final class ReopenCase
{
    public function __construct(
        private readonly CaseRepository $cases,
        private readonly CaseEventPublisher $events,
        private readonly TransactionManager $transactions,
    ) {}

    public function handle(ReopenCaseCommand $command): void
    {
        $this->transactions->run(function () use ($command): void {
            $case = $this->cases->get($command->caseId);

            $case->reopen($command->reopenedBy, $command->reason, CarbonImmutable::now());

            $this->cases->save($case);
            $this->events->publish($case->pullRecordedEvents());
        });
    }
}
