<?php

declare(strict_types=1);

namespace App\Interfaces\Console\Commands;

use App\Application\Cases\Handlers\DetectSlaBreaches;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class DetectCaseSlaBreaches extends Command
{
    protected $signature = 'cases:detect-sla-breaches';

    protected $description = 'Flag open cases whose SLA deadline has passed and queue manager notifications.';

    public function handle(DetectSlaBreaches $handler): int
    {
        $breached = $handler->handle(CarbonImmutable::now());

        $this->info("Detected {$breached} newly breached case(s).");

        return self::SUCCESS;
    }
}
