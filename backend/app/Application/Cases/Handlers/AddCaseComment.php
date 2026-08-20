<?php

declare(strict_types=1);

namespace App\Application\Cases\Handlers;

use App\Application\Cases\Commands\AddCaseCommentCommand;
use App\Application\Cases\Contracts\CaseCommentWriter;
use App\Application\Shared\Contracts\TransactionManager;

final class AddCaseComment
{
    public function __construct(
        private readonly CaseCommentWriter $comments,
        private readonly TransactionManager $transactions,
    ) {}

    public function handle(AddCaseCommentCommand $command): string
    {
        return $this->transactions->run(
            fn (): string => $this->comments->add($command->caseId, $command->authorId, $command->body)
        );
    }
}
