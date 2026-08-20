<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Cases;

use App\Application\Cases\Commands\CreateCaseCommand;
use App\Application\Cases\Contracts\CaseQueryService;
use App\Application\Cases\Handlers\CreateCase;
use App\Domain\Cases\Enums\CasePriority;
use App\Domain\Cases\ValueObjects\CaseId;
use App\Domain\Shared\UserId;
use App\Infrastructure\Persistence\Eloquent\CaseRecord;
use App\Interfaces\Http\Controllers\Controller;
use App\Interfaces\Http\Requests\Cases\CreateCaseRequest;
use App\Interfaces\Http\Requests\Cases\SearchCasesRequest;
use App\Interfaces\Http\Resources\CaseListItemResource;
use App\Interfaces\Http\Resources\CaseResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CaseController extends Controller
{
    public function __construct(private readonly CaseQueryService $queryService) {}

    public function index(SearchCasesRequest $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', CaseRecord::class);

        return CaseListItemResource::collection($this->queryService->search($request->toFilters()));
    }

    public function store(CreateCaseRequest $request, CreateCase $handler): JsonResponse
    {
        $data = $request->validated();

        $caseId = $handler->handle(new CreateCaseCommand(
            title: $data['title'],
            description: $data['description'],
            priority: CasePriority::from($data['priority']),
            createdBy: UserId::fromString($request->user()->id),
        ));

        $case = $this->queryService->find($caseId);

        return (new CaseResource($case))->response()->setStatusCode(201);
    }

    public function show(CaseRecord $case): CaseResource
    {
        $this->authorize('view', $case);

        return new CaseResource($this->queryService->find(CaseId::fromString($case->id)));
    }
}
