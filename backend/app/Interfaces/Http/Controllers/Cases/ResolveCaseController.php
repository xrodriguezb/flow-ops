<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Cases;

use App\Application\Cases\Commands\ResolveCaseCommand;
use App\Application\Cases\Contracts\CaseQueryService;
use App\Application\Cases\Handlers\ResolveCase;
use App\Domain\Cases\ValueObjects\CaseId;
use App\Domain\Shared\UserId;
use App\Infrastructure\Persistence\Eloquent\CaseRecord;
use App\Interfaces\Http\Controllers\Controller;
use App\Interfaces\Http\Requests\Cases\ResolveCaseRequest;
use App\Interfaces\Http\Resources\CaseResource;

class ResolveCaseController extends Controller
{
    public function __invoke(
        ResolveCaseRequest $request,
        CaseRecord $case,
        ResolveCase $handler,
        CaseQueryService $queryService,
    ): CaseResource {
        $handler->handle(new ResolveCaseCommand(
            caseId: CaseId::fromString($case->id),
            resolvedBy: UserId::fromString($request->user()->id),
            resolution: $request->validated('resolution'),
        ));

        return new CaseResource($queryService->find(CaseId::fromString($case->id)));
    }
}
