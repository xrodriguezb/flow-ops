<?php

declare(strict_types=1);

namespace App\Domain\Cases\Enums;

enum CaseSlaState: string
{
    case OnTrack = 'on_track';
    case AtRisk = 'at_risk';
    case Breached = 'breached';
    case Met = 'met';
}
