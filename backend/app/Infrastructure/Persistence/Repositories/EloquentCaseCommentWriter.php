<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Application\Cases\Contracts\CaseCommentWriter;
use App\Domain\Cases\ValueObjects\CaseId;
use App\Domain\Shared\UserId;
use App\Infrastructure\Persistence\Eloquent\CaseActivityRecord;
use App\Infrastructure\Persistence\Eloquent\CaseCommentRecord;
use Carbon\CarbonImmutable;

final class EloquentCaseCommentWriter implements CaseCommentWriter
{
    public function add(CaseId $caseId, UserId $authorId, string $body): string
    {
        $now = CarbonImmutable::now();

        $comment = CaseCommentRecord::query()->create([
            'case_id' => $caseId->toString(),
            'author_id' => $authorId->toString(),
            'body' => $body,
        ]);

        CaseActivityRecord::query()->create([
            'case_id' => $caseId->toString(),
            'actor_id' => $authorId->toString(),
            'type' => 'case.comment_added',
            'description' => 'Comment added.',
            'context' => ['comment_id' => $comment->id],
            'created_at' => $now,
        ]);

        return $comment->id;
    }
}
