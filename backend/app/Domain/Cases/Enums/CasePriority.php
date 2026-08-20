<?php

declare(strict_types=1);

namespace App\Domain\Cases\Enums;

enum CasePriority: string
{
    case Low = 'low';
    case Normal = 'normal';
    case High = 'high';
    case Critical = 'critical';

    /**
     * Target resolution windows agreed with operations. Changing these
     * only affects cases created afterwards, since the deadline is fixed
     * at creation time.
     */
    public function targetHours(): int
    {
        return match ($this) {
            self::Low => 72,
            self::Normal => 48,
            self::High => 12,
            self::Critical => 4,
        };
    }
}
