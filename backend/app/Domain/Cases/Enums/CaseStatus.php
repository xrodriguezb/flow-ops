<?php

declare(strict_types=1);

namespace App\Domain\Cases\Enums;

enum CaseStatus: string
{
    case PendingReview = 'pending_review';
    case Assigned = 'assigned';
    case InProgress = 'in_progress';
    case Escalated = 'escalated';
    case Resolved = 'resolved';
    case Reopened = 'reopened';
    case Closed = 'closed';

    /**
     * Closed and Resolved cases stop accumulating active SLA time. Every
     * other status, including Reopened, is still considered live work.
     */
    public function isOpen(): bool
    {
        return ! in_array($this, [self::Resolved, self::Closed], true);
    }
}
