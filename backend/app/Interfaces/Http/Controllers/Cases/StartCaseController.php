<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Cases;

use App\Application\Cases\Commands\StartCaseCommand;
use App\Application\Cases\Contracts\CaseQueryService;
use App\Application\Cases\Handlers\StartCase;
use App\Domain\Cases\ValueObjects\CaseId;
use App\Domain\Shared\UserId;
use App\Infrastructure\Persistence\Eloquent\CaseRecord;
use App\Interfaces\Http\Controllers\Controller;
use App\Interfaces\Http\Requests\Cases\StartCaseRequest;
use App\Interfaces\Http\Resources\CaseResource;

class StartCaseController extends Controller
{
    public function __invoke(
        StartCaseRequest $request,
        CaseRecord $case,
        StartCase $handler,
        CaseQueryService $queryService,
    ): CaseResource {
        $handler->handle(new StartCaseCommand(
            caseId: CaseId::fromString($case->id),
            startedBy: UserId::fromString($request->user()->id),
        ));

        return new CaseResource($queryService->find(CaseId::fromString($case->id)));
    }
}
