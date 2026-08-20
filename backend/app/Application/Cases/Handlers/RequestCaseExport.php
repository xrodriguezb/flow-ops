<?php

declare(strict_types=1);

namespace App\Application\Cases\Handlers;

use App\Application\Cases\Commands\RequestCaseExportCommand;
use App\Application\Cases\Contracts\CaseExportRepository;

final class RequestCaseExport
{
    public function __construct(private readonly CaseExportRepository $exports) {}

    public function handle(RequestCaseExportCommand $command): string
    {
        return $this->exports->create($command->requestedBy, $command->filters);
    }
}
