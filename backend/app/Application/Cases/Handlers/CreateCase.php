<?php

declare(strict_types=1);

namespace App\Application\Cases\Handlers;

use App\Application\Cases\Commands\CreateCaseCommand;
use App\Application\Cases\Contracts\CaseEventPublisher;
use App\Application\Shared\Contracts\IdGenerator;
use App\Application\Shared\Contracts\TransactionManager;
use App\Domain\Cases\Contracts\CaseRepository;
use App\Domain\Cases\Entities\OperationalCase;
use App\Domain\Cases\ValueObjects\CaseId;
use Carbon\CarbonImmutable;

final class CreateCase
{
    public function __construct(
        private readonly CaseRepository $cases,
        private readonly CaseEventPublisher $events,
        private readonly TransactionManager $transactions,
        private readonly IdGenerator $ids,
    ) {}

    public function handle(CreateCaseCommand $command): CaseId
    {
        $case = OperationalCase::create(
            CaseId::fromString($this->ids->uuid()),
            $command->title,
            $command->description,
            $command->priority,
            $command->createdBy,
            CarbonImmutable::now(),
        );

        $this->transactions->run(function () use ($case): void {
            $this->cases->save($case);
            $this->events->publish($case->pullRecordedEvents());
        });

        return $case->id();
    }
}
