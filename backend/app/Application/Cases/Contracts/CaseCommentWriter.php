<?php

declare(strict_types=1);

namespace App\Application\Cases\Contracts;

use App\Domain\Cases\ValueObjects\CaseId;
use App\Domain\Shared\UserId;

interface CaseCommentWriter
{
    /**
     * Persists the comment and a matching activity timeline entry.
     * Returns the new comment's id.
     */
    public function add(CaseId $caseId, UserId $authorId, string $body): string;
}
