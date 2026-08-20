<?php

declare(strict_types=1);

use App\Domain\Cases\Entities\OperationalCase;
use App\Domain\Cases\Enums\CasePriority;
use App\Domain\Cases\Events\CaseSlaBreached;
use App\Domain\Cases\Exceptions\SlaAlreadyBreached;
use App\Domain\Cases\ValueObjects\CaseId;
use App\Domain\Shared\UserId;
use Carbon\CarbonImmutable;

it('marks a case as sla breached and records the event once', function () {
    $createdAt = CarbonImmutable::parse('2026-01-01 09:00:00');
    $case = OperationalCase::create(
        CaseId::fromString('11111111-1111-1111-1111-111111111111'),
        'Title',
        'Description',
        CasePriority::Critical,
        UserId::fromString('22222222-2222-2222-2222-222222222222'),
        $createdAt,
    );
    $case->pullRecordedEvents();

    $breachedAt = $createdAt->addHours(5);
    $case->markSlaBreached($breachedAt);

    expect($case->sla()->isBreached())->toBeTrue()
        ->and($case->sla()->breachedAt())->toEqual($breachedAt);

    $events = $case->pullRecordedEvents();
    expect($events)->toHaveCount(1)
        ->and($events[0])->toBeInstanceOf(CaseSlaBreached::class);
});

it('rejects marking an already breached case a second time', function () {
    $createdAt = CarbonImmutable::parse('2026-01-01 09:00:00');
    $case = OperationalCase::create(
        CaseId::fromString('11111111-1111-1111-1111-111111111111'),
        'Title',
        'Description',
        CasePriority::Critical,
        UserId::fromString('22222222-2222-2222-2222-222222222222'),
        $createdAt,
    );
    $case->markSlaBreached($createdAt->addHours(5));

    $case->markSlaBreached($createdAt->addHours(6));
})->throws(SlaAlreadyBreached::class);
