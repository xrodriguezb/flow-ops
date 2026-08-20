<?php

declare(strict_types=1);

namespace App\Domain\Cases\ValueObjects;

use App\Domain\Cases\Enums\CasePriority;
use App\Domain\Cases\Enums\CaseSlaState;
use Carbon\CarbonImmutable;

/**
 * Owns every SLA calculation for a case. The deadline is fixed at creation
 * time from the priority's target hours and never moves, reassignment or
 * escalation do not extend it. A case only stops accumulating active SLA
 * time once it is Resolved or Closed (see CaseStatus::isOpen()).
 */
final class CaseSla
{
    private const AT_RISK_RATIO = 0.25;

    public function __construct(
        private readonly CasePriority $priority,
        private readonly CarbonImmutable $startedAt,
        private readonly ?CarbonImmutable $breachedAt = null,
    ) {}

    public function deadline(): CarbonImmutable
    {
        return $this->startedAt->addHours($this->priority->targetHours());
    }

    public function isBreached(): bool
    {
        return $this->breachedAt !== null;
    }

    public function breachedAt(): ?CarbonImmutable
    {
        return $this->breachedAt;
    }

    public function withBreach(CarbonImmutable $at): self
    {
        return new self($this->priority, $this->startedAt, $this->breachedAt ?? $at);
    }

    public function hasElapsed(CarbonImmutable $now): bool
    {
        return $now->greaterThanOrEqualTo($this->deadline());
    }

    /**
     * Negative once the deadline has passed, this is deliberate so callers
     * can render "breached 18 minutes ago" without a second calculation.
     */
    public function remainingSeconds(CarbonImmutable $now): int
    {
        return (int) $now->diffInSeconds($this->deadline(), false);
    }

    public function state(CarbonImmutable $now, bool $caseIsOpen): CaseSlaState
    {
        if ($this->isBreached()) {
            return CaseSlaState::Breached;
        }

        if (! $caseIsOpen) {
            return CaseSlaState::Met;
        }

        if ($this->hasElapsed($now)) {
            return CaseSlaState::Breached;
        }

        $totalSeconds = $this->startedAt->diffInSeconds($this->deadline());
        $atRiskThreshold = (int) round($totalSeconds * self::AT_RISK_RATIO);

        if ($this->remainingSeconds($now) <= $atRiskThreshold) {
            return CaseSlaState::AtRisk;
        }

        return CaseSlaState::OnTrack;
    }
}
