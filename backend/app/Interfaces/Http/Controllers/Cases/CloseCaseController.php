<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Cases;

use App\Application\Cases\Commands\CloseCaseCommand;
use App\Application\Cases\Contracts\CaseQueryService;
use App\Application\Cases\Handlers\CloseCase;
use App\Domain\Cases\ValueObjects\CaseId;
use App\Domain\Shared\UserId;
use App\Infrastructure\Persistence\Eloquent\CaseRecord;
use App\Interfaces\Http\Controllers\Controller;
use App\Interfaces\Http\Requests\Cases\CloseCaseRequest;
use App\Interfaces\Http\Resources\CaseResource;

class CloseCaseController extends Controller
{
    public function __invoke(
        CloseCaseRequest $request,
        CaseRecord $case,
        CloseCase $handler,
        CaseQueryService $queryService,
    ): CaseResource {
        $handler->handle(new CloseCaseCommand(
            caseId: CaseId::fromString($case->id),
            closedBy: UserId::fromString($request->user()->id),
        ));

        return new CaseResource($queryService->find(CaseId::fromString($case->id)));
    }
}
