<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Cases;

use App\Application\Cases\Commands\AddCaseCommentCommand;
use App\Application\Cases\Handlers\AddCaseComment;
use App\Domain\Cases\ValueObjects\CaseId;
use App\Domain\Shared\UserId;
use App\Infrastructure\Persistence\Eloquent\CaseCommentRecord;
use App\Infrastructure\Persistence\Eloquent\CaseRecord;
use App\Interfaces\Http\Controllers\Controller;
use App\Interfaces\Http\Requests\Cases\CreateCaseCommentRequest;
use App\Interfaces\Http\Resources\CaseCommentResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CaseCommentController extends Controller
{
    public function index(CaseRecord $case): AnonymousResourceCollection
    {
        $this->authorize('view', $case);

        $comments = $case->comments()->with('author')->oldest('created_at')->get();

        return CaseCommentResource::collection($comments);
    }

    public function store(CreateCaseCommentRequest $request, CaseRecord $case, AddCaseComment $handler): JsonResponse
    {
        $commentId = $handler->handle(new AddCaseCommentCommand(
            caseId: CaseId::fromString($case->id),
            authorId: UserId::fromString($request->user()->id),
            body: $request->validated('body'),
        ));

        $comment = CaseCommentRecord::query()->with('author')->findOrFail($commentId);

        return (new CaseCommentResource($comment))->response()->setStatusCode(201);
    }
}
