<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Users\Enums\UserRole;
use App\Infrastructure\Persistence\Eloquent\CaseRecord;
use App\Infrastructure\Persistence\Eloquent\UserRecord;

/**
 * Who may attempt an action, separate from whether the domain allows it.
 * A domain failure is a 422, a policy failure is a 403.
 */
class CasePolicy
{
    public function viewAny(UserRecord $user): bool
    {
        return true;
    }

    public function view(UserRecord $user, CaseRecord $case): bool
    {
        if (in_array($user->role, [UserRole::Admin, UserRole::Manager], true)) {
            return true;
        }

        return $case->assignee_id === $user->id || $case->created_by === $user->id;
    }

    public function create(UserRecord $user): bool
    {
        return true;
    }

    public function assign(UserRecord $user, CaseRecord $case): bool
    {
        return in_array($user->role, [UserRole::Admin, UserRole::Manager], true);
    }

    public function start(UserRecord $user, CaseRecord $case): bool
    {
        if (in_array($user->role, [UserRole::Admin, UserRole::Manager], true)) {
            return true;
        }

        return $case->assignee_id === $user->id;
    }

    public function escalate(UserRecord $user, CaseRecord $case): bool
    {
        return in_array($user->role, [UserRole::Admin, UserRole::Manager], true);
    }

    public function resolve(UserRecord $user, CaseRecord $case): bool
    {
        if (in_array($user->role, [UserRole::Admin, UserRole::Manager], true)) {
            return true;
        }

        return $case->assignee_id === $user->id;
    }

    public function reopen(UserRecord $user, CaseRecord $case): bool
    {
        return in_array($user->role, [UserRole::Admin, UserRole::Manager], true);
    }

    public function close(UserRecord $user, CaseRecord $case): bool
    {
        return in_array($user->role, [UserRole::Admin, UserRole::Manager], true);
    }

    public function comment(UserRecord $user, CaseRecord $case): bool
    {
        if (in_array($user->role, [UserRole::Admin, UserRole::Manager], true)) {
            return true;
        }

        return $case->assignee_id === $user->id;
    }
}
