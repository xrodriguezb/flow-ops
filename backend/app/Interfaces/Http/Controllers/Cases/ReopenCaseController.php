<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Cases;

use App\Application\Cases\Commands\ReopenCaseCommand;
use App\Application\Cases\Contracts\CaseQueryService;
use App\Application\Cases\Handlers\ReopenCase;
use App\Domain\Cases\ValueObjects\CaseId;
use App\Domain\Shared\UserId;
use App\Infrastructure\Persistence\Eloquent\CaseRecord;
use App\Interfaces\Http\Controllers\Controller;
use App\Interfaces\Http\Requests\Cases\ReopenCaseRequest;
use App\Interfaces\Http\Resources\CaseResource;

class ReopenCaseController extends Controller
{
    public function __invoke(
        ReopenCaseRequest $request,
        CaseRecord $case,
        ReopenCase $handler,
        CaseQueryService $queryService,
    ): CaseResource {
        $handler->handle(new ReopenCaseCommand(
            caseId: CaseId::fromString($case->id),
            reopenedBy: UserId::fromString($request->user()->id),
            reason: $request->validated('reason'),
        ));

        return new CaseResource($queryService->find(CaseId::fromString($case->id)));
    }
}
