<?php

declare(strict_types=1);

namespace App\Application\Cases\Contracts;

use App\Domain\Cases\Events\CaseAssigned;
use App\Domain\Cases\Events\CaseClosed;
use App\Domain\Cases\Events\CaseCreated;
use App\Domain\Cases\Events\CaseEscalated;
use App\Domain\Cases\Events\CaseReopened;
use App\Domain\Cases\Events\CaseResolved;
use App\Domain\Cases\Events\CaseSlaBreached;
use App\Domain\Cases\Events\CaseStarted;

interface CaseEventPublisher
{
    /**
     * Persists each recorded case event as both an activity timeline entry
     * and a transactional outbox message, inside the caller's transaction.
     *
     * @param  list<CaseCreated|CaseAssigned|CaseStarted|CaseEscalated|CaseResolved|CaseReopened|CaseClosed|CaseSlaBreached>  $events
     */
    public function publish(array $events): void;
}
