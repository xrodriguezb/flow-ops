<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Cases;

use App\Application\Cases\Commands\AssignCaseCommand;
use App\Application\Cases\Contracts\CaseQueryService;
use App\Application\Cases\Handlers\AssignCase;
use App\Domain\Cases\ValueObjects\CaseId;
use App\Domain\Shared\UserId;
use App\Infrastructure\Persistence\Eloquent\CaseRecord;
use App\Interfaces\Http\Controllers\Controller;
use App\Interfaces\Http\Requests\Cases\AssignCaseRequest;
use App\Interfaces\Http\Resources\CaseResource;

class AssignCaseController extends Controller
{
    public function __invoke(
        AssignCaseRequest $request,
        CaseRecord $case,
        AssignCase $handler,
        CaseQueryService $queryService,
    ): CaseResource {
        $handler->handle(new AssignCaseCommand(
            caseId: CaseId::fromString($case->id),
            agentId: UserId::fromString($request->validated('agent_id')),
            assignedBy: UserId::fromString($request->user()->id),
        ));

        return new CaseResource($queryService->find(CaseId::fromString($case->id)));
    }
}
