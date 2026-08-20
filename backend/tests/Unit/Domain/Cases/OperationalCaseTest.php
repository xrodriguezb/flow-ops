<?php

declare(strict_types=1);

use App\Domain\Cases\Entities\OperationalCase;
use App\Domain\Cases\Enums\CasePriority;
use App\Domain\Cases\Enums\CaseStatus;
use App\Domain\Cases\Events\CaseAssigned;
use App\Domain\Cases\Events\CaseClosed;
use App\Domain\Cases\Events\CaseCreated;
use App\Domain\Cases\Events\CaseEscalated;
use App\Domain\Cases\Events\CaseReopened;
use App\Domain\Cases\Events\CaseResolved;
use App\Domain\Cases\Events\CaseStarted;
use App\Domain\Cases\Exceptions\CaseAlreadyAssigned;
use App\Domain\Cases\Exceptions\InvalidCaseTransition;
use App\Domain\Cases\ValueObjects\CaseId;
use App\Domain\Shared\UserId;
use Carbon\CarbonImmutable;

function makeCase(CasePriority $priority = CasePriority::Normal, ?CarbonImmutable $now = null): OperationalCase
{
    return OperationalCase::create(
        CaseId::fromString('11111111-1111-1111-1111-111111111111'),
        'Payment reconciliation mismatch',
        'Ledger does not match provider settlement report for batch 44.',
        $priority,
        UserId::fromString('22222222-2222-2222-2222-222222222222'),
        $now ?? CarbonImmutable::parse('2026-01-01 09:00:00'),
    );
}

function anAgent(): UserId
{
    return UserId::fromString('33333333-3333-3333-3333-333333333333');
}

function aManager(): UserId
{
    return UserId::fromString('44444444-4444-4444-4444-444444444444');
}

it('creates a pending review case and records the fact', function () {
    $case = makeCase();

    expect($case->status())->toBe(CaseStatus::PendingReview)
        ->and($case->assigneeId())->toBeNull();

    $events = $case->pullRecordedEvents();

    expect($events)->toHaveCount(1)
        ->and($events[0])->toBeInstanceOf(CaseCreated::class);
});

it('assigns a pending review case to an agent', function () {
    $case = makeCase();
    $case->pullRecordedEvents();

    $case->assignTo(anAgent(), aManager(), CarbonImmutable::parse('2026-01-01 09:05:00'));

    expect($case->status())->toBe(CaseStatus::Assigned)
        ->and($case->assigneeId()->equals(anAgent()))->toBeTrue();

    $events = $case->pullRecordedEvents();
    expect($events[0])->toBeInstanceOf(CaseAssigned::class);
});

it('rejects assigning the same agent twice', function () {
    $case = makeCase();
    $now = CarbonImmutable::parse('2026-01-01 09:05:00');
    $case->assignTo(anAgent(), aManager(), $now);

    $case->assignTo(anAgent(), aManager(), $now);
})->throws(CaseAlreadyAssigned::class);

it('allows reassigning an in progress case to a different agent', function () {
    $case = makeCase();
    $now = CarbonImmutable::parse('2026-01-01 09:05:00');
    $case->assignTo(anAgent(), aManager(), $now);
    $case->start(anAgent(), $now);

    $otherAgent = UserId::fromString('55555555-5555-5555-5555-555555555555');
    $case->assignTo($otherAgent, aManager(), $now);

    expect($case->assigneeId()->equals($otherAgent))->toBeTrue()
        ->and($case->status())->toBe(CaseStatus::InProgress);
});

it('starts an assigned case', function () {
    $case = makeCase();
    $now = CarbonImmutable::parse('2026-01-01 09:05:00');
    $case->assignTo(anAgent(), aManager(), $now);
    $case->pullRecordedEvents();

    $case->start(anAgent(), $now);

    expect($case->status())->toBe(CaseStatus::InProgress);
    expect($case->pullRecordedEvents()[0])->toBeInstanceOf(CaseStarted::class);
});

it('rejects starting an unassigned case', function () {
    $case = makeCase();

    $case->start(anAgent(), CarbonImmutable::now());
})->throws(InvalidCaseTransition::class);

it('escalates an in progress case with a reason', function () {
    $case = makeCase();
    $now = CarbonImmutable::parse('2026-01-01 09:05:00');
    $case->assignTo(anAgent(), aManager(), $now);
    $case->start(anAgent(), $now);
    $case->pullRecordedEvents();

    $case->escalate(aManager(), 'Requires payments team investigation', $now);

    expect($case->status())->toBe(CaseStatus::Escalated)
        ->and($case->escalationReason())->toBe('Requires payments team investigation');
    expect($case->pullRecordedEvents()[0])->toBeInstanceOf(CaseEscalated::class);
});

it('rejects escalating a case that has not started', function () {
    $case = makeCase();
    $case->assignTo(anAgent(), aManager(), CarbonImmutable::now());

    $case->escalate(aManager(), 'reason', CarbonImmutable::now());
})->throws(InvalidCaseTransition::class);

it('resumes work on an escalated case', function () {
    $case = makeCase();
    $now = CarbonImmutable::parse('2026-01-01 09:05:00');
    $case->assignTo(anAgent(), aManager(), $now);
    $case->start(anAgent(), $now);
    $case->escalate(aManager(), 'reason', $now);

    $case->start(anAgent(), $now);

    expect($case->status())->toBe(CaseStatus::InProgress);
});

it('resolves an in progress case', function () {
    $case = makeCase();
    $now = CarbonImmutable::parse('2026-01-01 09:05:00');
    $case->assignTo(anAgent(), aManager(), $now);
    $case->start(anAgent(), $now);
    $case->pullRecordedEvents();

    $case->resolve(anAgent(), 'Corrected the settlement batch reference.', $now);

    expect($case->status())->toBe(CaseStatus::Resolved)
        ->and($case->resolution())->toBe('Corrected the settlement batch reference.')
        ->and($case->resolvedAt())->not->toBeNull();
    expect($case->pullRecordedEvents()[0])->toBeInstanceOf(CaseResolved::class);
});

it('rejects resolving a case that is not in progress', function () {
    $case = makeCase();

    $case->resolve(anAgent(), 'resolution', CarbonImmutable::now());
})->throws(InvalidCaseTransition::class);

it('reopens a resolved case', function () {
    $case = makeCase();
    $now = CarbonImmutable::parse('2026-01-01 09:05:00');
    $case->assignTo(anAgent(), aManager(), $now);
    $case->start(anAgent(), $now);
    $case->resolve(anAgent(), 'resolution', $now);
    $case->pullRecordedEvents();

    $case->reopen(aManager(), 'Customer reported the issue persists.', $now);

    expect($case->status())->toBe(CaseStatus::Reopened)
        ->and($case->resolvedAt())->toBeNull();
    expect($case->pullRecordedEvents()[0])->toBeInstanceOf(CaseReopened::class);
});

it('rejects closing a case that has not been resolved', function () {
    $case = makeCase();

    $case->close(aManager(), CarbonImmutable::now());
})->throws(InvalidCaseTransition::class);

it('closes a resolved case', function () {
    $case = makeCase();
    $now = CarbonImmutable::parse('2026-01-01 09:05:00');
    $case->assignTo(anAgent(), aManager(), $now);
    $case->start(anAgent(), $now);
    $case->resolve(anAgent(), 'resolution', $now);
    $case->pullRecordedEvents();

    $case->close(aManager(), $now);

    expect($case->status())->toBe(CaseStatus::Closed)
        ->and($case->closedAt())->not->toBeNull();
    expect($case->pullRecordedEvents()[0])->toBeInstanceOf(CaseClosed::class);
});

it('rejects closing an already closed case', function () {
    $case = makeCase();
    $now = CarbonImmutable::parse('2026-01-01 09:05:00');
    $case->assignTo(anAgent(), aManager(), $now);
    $case->start(anAgent(), $now);
    $case->resolve(anAgent(), 'resolution', $now);
    $case->close(aManager(), $now);

    $case->close(aManager(), $now);
})->throws(InvalidCaseTransition::class);
