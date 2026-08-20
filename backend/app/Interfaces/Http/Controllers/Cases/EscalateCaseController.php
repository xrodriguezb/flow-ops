<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Cases;

use App\Application\Cases\Commands\EscalateCaseCommand;
use App\Application\Cases\Contracts\CaseQueryService;
use App\Application\Cases\Handlers\EscalateCase;
use App\Domain\Cases\ValueObjects\CaseId;
use App\Domain\Shared\UserId;
use App\Infrastructure\Persistence\Eloquent\CaseRecord;
use App\Interfaces\Http\Controllers\Controller;
use App\Interfaces\Http\Requests\Cases\EscalateCaseRequest;
use App\Interfaces\Http\Resources\CaseResource;

class EscalateCaseController extends Controller
{
    public function __invoke(
        EscalateCaseRequest $request,
        CaseRecord $case,
        EscalateCase $handler,
        CaseQueryService $queryService,
    ): CaseResource {
        $handler->handle(new EscalateCaseCommand(
            caseId: CaseId::fromString($case->id),
            escalatedBy: UserId::fromString($request->user()->id),
            reason: $request->validated('reason'),
        ));

        return new CaseResource($queryService->find(CaseId::fromString($case->id)));
    }
}
