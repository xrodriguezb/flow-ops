<?php

declare(strict_types=1);

use App\Domain\Cases\Enums\CasePriority;
use App\Domain\Cases\Enums\CaseSlaState;
use App\Domain\Cases\ValueObjects\CaseSla;
use Carbon\CarbonImmutable;

it('calculates the deadline from priority target hours', function () {
    $startedAt = CarbonImmutable::parse('2026-01-01 09:00:00');
    $sla = new CaseSla(CasePriority::Critical, $startedAt);

    expect($sla->deadline())->toEqual($startedAt->addHours(4));
});

it('reports on track well before the deadline', function () {
    $startedAt = CarbonImmutable::parse('2026-01-01 09:00:00');
    $sla = new CaseSla(CasePriority::Normal, $startedAt);

    $state = $sla->state($startedAt->addHours(1), caseIsOpen: true);

    expect($state)->toBe(CaseSlaState::OnTrack);
});

it('reports at risk once remaining time drops below the threshold', function () {
    $startedAt = CarbonImmutable::parse('2026-01-01 09:00:00');
    $sla = new CaseSla(CasePriority::Normal, $startedAt);

    $state = $sla->state($startedAt->addHours(37), caseIsOpen: true);

    expect($state)->toBe(CaseSlaState::AtRisk);
});

it('reports breached once the deadline has elapsed', function () {
    $startedAt = CarbonImmutable::parse('2026-01-01 09:00:00');
    $sla = new CaseSla(CasePriority::High, $startedAt);

    $state = $sla->state($startedAt->addHours(13), caseIsOpen: true);

    expect($state)->toBe(CaseSlaState::Breached);
});

it('freezes as met once a case closes before breaching', function () {
    $startedAt = CarbonImmutable::parse('2026-01-01 09:00:00');
    $sla = new CaseSla(CasePriority::Low, $startedAt);

    $state = $sla->state($startedAt->addDays(10), caseIsOpen: false);

    expect($state)->toBe(CaseSlaState::Met);
});

it('keeps reporting breached for a closed case that breached before closing', function () {
    $startedAt = CarbonImmutable::parse('2026-01-01 09:00:00');
    $breachedAt = $startedAt->addHours(5);
    $sla = new CaseSla(CasePriority::Low, $startedAt, $breachedAt);

    $state = $sla->state($startedAt->addDays(10), caseIsOpen: false);

    expect($state)->toBe(CaseSlaState::Breached);
});

it('records when a breach happened and does not move it on a second breach', function () {
    $startedAt = CarbonImmutable::parse('2026-01-01 09:00:00');
    $sla = new CaseSla(CasePriority::Critical, $startedAt);

    $firstBreach = $startedAt->addHours(5);
    $breached = $sla->withBreach($firstBreach);

    $secondAttempt = $breached->withBreach($startedAt->addHours(6));

    expect($breached->breachedAt())->toEqual($firstBreach)
        ->and($secondAttempt->breachedAt())->toEqual($firstBreach);
});

it('reports negative remaining seconds once the deadline has passed', function () {
    $startedAt = CarbonImmutable::parse('2026-01-01 09:00:00');
    $sla = new CaseSla(CasePriority::Critical, $startedAt);

    $remaining = $sla->remainingSeconds($startedAt->addHours(5));

    expect($remaining)->toBeLessThan(0);
});
